export type ChatTopic = "packages" | "venues" | "vendors";

export interface ChatCard {
	title: string;
	description: string;
	image?: string;
	actions?: {
		label: string;
		href: string;
	}[];
}

export function isChatCardAction(
	value: unknown,
): value is NonNullable<ChatCard["actions"]>[number] {
	if (!value || typeof value !== "object" || Array.isArray(value)) {
		return false;
	}
	const action = value as Record<string, unknown>;
	return typeof action.label === "string" && typeof action.href === "string";
}

export function isChatCard(value: unknown): value is ChatCard {
	if (!value || typeof value !== "object" || Array.isArray(value)) {
		return false;
	}
	const card = value as Record<string, unknown>;
	return (
		typeof card.title === "string" &&
		typeof card.description === "string" &&
		(card.image === undefined || typeof card.image === "string") &&
		(card.actions === undefined ||
			(Array.isArray(card.actions) && card.actions.every(isChatCardAction)))
	);
}

export interface ChatSuggestion {
	label: string;
	action?: "contact";
	topic?: ChatTopic;
}

export interface ChatClarify {
	question: string;
	options: string[];
}

export interface ChatSource {
	label: string;
	href: string;
	updatedAt?: string;
}

export interface ChatResult {
	success: boolean;
	answer: string;
	cards: ChatCard[];
	offerContact: boolean;
	unanswered?: boolean;
	confidence?: number;
	suggestions?: ChatSuggestion[];
	clarify?: ChatClarify;
	source?: ChatSource;
	topic?: ChatTopic;
}

export function isChatTopic(value: unknown): value is ChatTopic {
	return value === "packages" || value === "venues" || value === "vendors";
}

export function isChatClarify(value: unknown): value is ChatClarify {
	if (!value || typeof value !== "object" || Array.isArray(value)) {
		return false;
	}
	const clarify = value as Record<string, unknown>;
	return (
		typeof clarify.question === "string" &&
		Array.isArray(clarify.options) &&
		clarify.options.length > 0 &&
		clarify.options.length <= 6 &&
		clarify.options.every(
			(option) => typeof option === "string" && option.length <= 120,
		)
	);
}

export function isChatSource(value: unknown): value is ChatSource {
	if (!isChatCardAction(value)) return false;
	const updatedAt = (value as Record<string, unknown>).updatedAt;
	return (
		updatedAt === undefined ||
		(typeof updatedAt === "string" && Number.isFinite(Date.parse(updatedAt)))
	);
}

export function isChatSuggestion(value: unknown): value is ChatSuggestion {
	if (!value || typeof value !== "object" || Array.isArray(value)) {
		return false;
	}
	const suggestion = value as Record<string, unknown>;
	return (
		typeof suggestion.label === "string" &&
		(suggestion.action === undefined || suggestion.action === "contact") &&
		(suggestion.topic === undefined || isChatTopic(suggestion.topic))
	);
}

export interface SavedPackageMeta {
	price?: string;
	capacity?: string;
	description?: string;
}

export interface SavedPackage {
	title: string;
	href: string;
	meta?: SavedPackageMeta;
}

export interface StoredChatMessage {
	sender: "you" | "sita";
	text: string;
	at?: number;
	cards?: ChatCard[];
	suggestions?: ChatSuggestion[];
	clarify?: ChatClarify;
	source?: ChatSource;
	topic?: ChatTopic;
}
