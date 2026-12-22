import type { APIRoute } from "astro";
import { json } from "../../../lib/http.js";
import { getPageBatch } from "../../../lib/services/batchService.js";
import { toApiError } from "../../../lib/utils/errors.js";
import { logger } from "../../../lib/utils/logger.js";

export const GET: APIRoute = async () => {
	try {
		const data = await getPageBatch("venues");
		const venues = Array.isArray(data.venues)
			? data.venues.flatMap((value: unknown) => {
					if (!value || typeof value !== "object") return [];
					const venue = value as Record<string, unknown>;
					const name = typeof venue.name === "string" ? venue.name.trim() : "";
					const image =
						typeof venue.image === "string" &&
						/^(https?:\/\/|\/(?!\/))/i.test(venue.image)
							? venue.image
							: "";
					if (!name || !image) return [];
					const city = typeof venue.city === "string" ? venue.city.trim() : "";
					const address =
						typeof venue.address === "string" ? venue.address.trim() : "";
					const addressParts = address
						.split(",")
						.map((part) => part.trim())
						.filter(Boolean);
					const addressLocation =
						addressParts.length > 1
							? addressParts[addressParts.length - 2]
							: (addressParts[0] ?? "");
					return [
						{
							name,
							location:
								city || addressLocation.replace(/^Kota Bks$/i, "Kota Bekasi"),
							image,
						},
					];
				})
			: [];

		const shuffled = [...venues];
		for (let index = shuffled.length - 1; index > 0; index -= 1) {
			const randomIndex = Math.floor(Math.random() * (index + 1));
			[shuffled[index], shuffled[randomIndex]] = [
				shuffled[randomIndex],
				shuffled[index],
			];
		}

		return json({ venues: shuffled.slice(0, 20) });
	} catch (error) {
		const apiError = toApiError(error);
		logger.error("portfolio.venues.failed", {
			error: apiError.message.slice(0, 200),
		});
		return json(
			{
				success: false,
				message: "Venue information is temporarily unavailable.",
			},
			502,
		);
	}
};
