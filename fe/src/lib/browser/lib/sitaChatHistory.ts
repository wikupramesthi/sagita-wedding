import {
	isChatCard,
	isChatClarify,
	isChatSource,
	isChatSuggestion,
	isChatTopic,
	type StoredChatMessage,
} from "./sitaChatTypes.js";

export const CHAT_HISTORY_KEY = "sita-chat-history-v2";
export const LEGACY_CHAT_HISTORY_KEY = "sita-chat-history-v1";
export const MAX_HISTORY_MESSAGES = 40;

export function parseStoredMessage(item: unknown): StoredChatMessage | null {
	if (!item || typeof item !== "object" || Array.isArray(item)) return null;
	const record = item as Record<string, unknown>;
	if (
		(record.sender !== "you" && record.sender !== "sita") ||
		typeof record.text !== "string" ||
		!record.text.trim()
	) {
		return null;
	}
	const message: StoredChatMessage = {
		sender: record.sender,
		text: record.text.slice(0, 5000),
	};
	if (
		typeof record.at === "number" &&
		Number.isFinite(record.at) &&
		record.at > 0
	) {
		message.at = Math.floor(record.at);
	}
	const cards = record.cards;
	if (Array.isArray(cards) && cards.every(isChatCard)) {
		message.cards = cards.slice(0, 6);
	}
	const suggestions = record.suggestions;
	if (Array.isArray(suggestions) && suggestions.every(isChatSuggestion)) {
		message.suggestions = suggestions.slice(0, 6);
	}
	if (isChatClarify(record.clarify)) message.clarify = record.clarify;
	if (isChatSource(record.source)) message.source = record.source;
	if (isChatTopic(record.topic)) message.topic = record.topic;
	return message;
}

export function parseChatHistory(raw: string | null): StoredChatMessage[] {
	if (!raw) return [];
	try {
		const parsed: unknown = JSON.parse(raw);
		if (!Array.isArray(parsed)) return [];
		return parsed.flatMap((item) => {
			const message = parseStoredMessage(item);
			return message ? [message] : [];
		});
	} catch {
		return [];
	}
}

export function persistChatHistory(history: StoredChatMessage[]): boolean {
	try {
		const trimmed = history.slice(-MAX_HISTORY_MESSAGES);
		localStorage.setItem(CHAT_HISTORY_KEY, JSON.stringify(trimmed));
		return true;
	} catch {
		return false;
	}
}

export function readChatHistory(): StoredChatMessage[] {
	try {
		const current = parseChatHistory(localStorage.getItem(CHAT_HISTORY_KEY));
		if (current.length) return current;
	} catch {
		/* ignore unavailable storage */
	}
	try {
		const legacy = parseChatHistory(
			sessionStorage.getItem(LEGACY_CHAT_HISTORY_KEY),
		);
		if (legacy.length) {
			persistChatHistory(legacy);
			return legacy;
		}
	} catch {
		/* ignore unavailable storage */
	}
	return [];
}

export function appendChatHistory(message: StoredChatMessage): void {
	const history = readChatHistory();
	history.push(message);
	persistChatHistory(history);
}

export function clearChatHistory(): void {
	try {
		localStorage.removeItem(CHAT_HISTORY_KEY);
		sessionStorage.removeItem(LEGACY_CHAT_HISTORY_KEY);
	} catch {
		/* ignore unavailable storage */
	}
}
