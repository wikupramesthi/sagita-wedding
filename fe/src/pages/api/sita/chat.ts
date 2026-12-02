import type { APIRoute } from "astro";
import { clientIp, json, takeRateLimit } from "../../../lib/http.js";
import { getBatchContentUpdatedAt } from "../../../lib/services/batchService.js";
import { answerSitaQuestion } from "../../../lib/services/sitaService.js";
import { toApiError } from "../../../lib/utils/errors.js";
import { logger } from "../../../lib/utils/logger.js";
import { validateSitaChat } from "../../../lib/utils/validate.js";
import { limitHeaders, readRecord } from "../_shared.js";

export const POST: APIRoute = async ({ request, locals, clientAddress }) => {
	const limit = 15;
	const hit = takeRateLimit(
		`sita-chat:${clientIp(request, clientAddress)}`,
		limit,
	);
	const headers = limitHeaders(hit, limit);
	if (!hit.ok) {
		return json(
			{
				success: false,
				message: "Too many chat messages, please try again shortly.",
			},
			429,
			headers,
		);
	}

	try {
		const { message, locale, context } = validateSitaChat(
			await readRecord(request),
		);
		const officeAddress = (locals.site as { address?: string } | undefined)
			?.address;
		const result = await answerSitaQuestion(message, locale, context, {
			officeAddress,
		});
		const contentUpdatedAt = getBatchContentUpdatedAt();
		const answer =
			result.source && contentUpdatedAt
				? {
						...result,
						source: { ...result.source, updatedAt: contentUpdatedAt },
					}
				: result;
		const wantsStream = (request.headers.get("accept") ?? "").includes(
			"application/x-ndjson",
		);
		if (wantsStream) {
			const encoder = new TextEncoder();
			const chunks = answer.answer.match(/\S+\s*/g) ?? [answer.answer];
			const stream = new ReadableStream<Uint8Array>({
				start(controller) {
					for (const chunk of chunks) {
						controller.enqueue(
							encoder.encode(
								`${JSON.stringify({ type: "delta", text: chunk })}\n`,
							),
						);
					}
					controller.enqueue(
						encoder.encode(
							`${JSON.stringify({ type: "done", success: true, ...answer })}\n`,
						),
					);
					controller.close();
				},
			});
			const streamHeaders = new Headers(headers);
			streamHeaders.set("Content-Type", "application/x-ndjson; charset=utf-8");
			streamHeaders.set("Cache-Control", "no-store");
			return new Response(stream, {
				status: 200,
				headers: streamHeaders,
			});
		}
		return json({ success: true, ...answer }, 200, headers);
	} catch (e) {
		const err = toApiError(e);
		const status = Number(err.status) || 503;
		const isClientError = status >= 400 && status < 500;
		if (!isClientError) {
			logger.error("sita.chat.failed", {
				error: err.message.slice(0, 200),
			});
		}
		return json(
			{
				success: false,
				message: isClientError
					? err.message || "Invalid chat question."
					: "Sagita data is temporarily unavailable. Please try again or contact the team.",
			},
			status,
			headers,
		);
	}
};
