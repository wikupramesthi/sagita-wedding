import type { SavedPackage } from "./sitaChatTypes.js";

export const SHORTLIST_KEY = "sita-package-shortlist-v1";
export const MAX_SHORTLIST_ITEMS = 20;

export function isShortlistHref(value: string): boolean {
	return /^\/(?:packages\/[a-z0-9][a-z0-9-]*|vendors|venues(?:#venue-[a-z0-9][a-z0-9-]*)?)$/i.test(
		value,
	);
}

export function sameSavedPackage(
	left: SavedPackage,
	right: SavedPackage,
): boolean {
	return left.href === right.href && left.title === right.title;
}

export function savedPackageKind(
	href: string,
): "package" | "venue" | "vendor" | "other" {
	if (href.startsWith("/packages/")) return "package";
	if (href.startsWith("/venues")) return "venue";
	if (href.startsWith("/vendors")) return "vendor";
	return "other";
}

export function parseSavedPackages(raw: string | null): SavedPackage[] {
	if (!raw) return [];
	try {
		const parsed: unknown = JSON.parse(raw);
		if (!Array.isArray(parsed)) return [];
		return parsed.flatMap((item) => {
			if (!item || typeof item !== "object" || Array.isArray(item)) {
				return [];
			}
			const record = item as Record<string, unknown>;
			return typeof record.title === "string" &&
				record.title.trim() &&
				typeof record.href === "string" &&
				isShortlistHref(record.href)
				? [{ title: record.title.trim().slice(0, 120), href: record.href }]
				: [];
		});
	} catch {
		return [];
	}
}

export function readSavedPackages(): SavedPackage[] {
	try {
		return parseSavedPackages(localStorage.getItem(SHORTLIST_KEY));
	} catch (error) {
		console.error("Could not read Sita package shortlist", error);
		return [];
	}
}

export function persistSavedPackages(items: SavedPackage[]): boolean {
	try {
		localStorage.setItem(SHORTLIST_KEY, JSON.stringify(items));
		return true;
	} catch (error) {
		console.error("Could not save Sita package shortlist", error);
		return false;
	}
}
