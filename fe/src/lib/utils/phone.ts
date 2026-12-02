/**
 * Normalisasi & validasi nomor WhatsApp Indonesia.
 * Murni tanpa I/O sehingga dipakai server (validate.ts) maupun browser
 * (sita-chat.ts) dari sumber yang sama.
 */
export function normalizeIndonesianPhone(value: unknown): string | null {
	const raw = String(value ?? "").trim();
	if (!raw) return null;
	if (!/^[0-9+\-\s().]+$/.test(raw)) return null;
	const digits = raw.replace(/\D/g, "");
	if (!digits) return null;

	let local = digits;
	if (local.startsWith("00")) local = local.slice(2);
	if (local.startsWith("62")) local = local.slice(2);
	if (!local.startsWith("0") && local.startsWith("8")) local = `0${local}`;

	if (!/^08[1-9]\d{6,11}$/.test(local)) return null;
	return local;
}

export function isValidIndonesianPhone(value: unknown): boolean {
	return normalizeIndonesianPhone(value) !== null;
}
