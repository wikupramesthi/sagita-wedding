import { describe, expect, it } from "vitest";

import {
	isValidIndonesianPhone,
	normalizeIndonesianPhone,
} from "../src/lib/utils/phone.js";

describe("normalizeIndonesianPhone", () => {
	it.each([
		["081234567890", "081234567890"],
		["+62 812-3456-7890", "081234567890"],
		["62 812 3456 7890", "081234567890"],
		["+62 0812-3456-7890", "081234567890"],
		["62081234567890", "081234567890"],
		["0062 812 3456 7890", "081234567890"],
		["81234567890", "081234567890"],
		["0812.3456.7890", "081234567890"],
	])("normalizes %s to %s", (input, expected) => {
		expect(normalizeIndonesianPhone(input)).toBe(expected);
	});

	it.each([
		"",
		"   ",
		"12345",
		"0212345678",
		"08123",
		"abc",
		"+1 202 555 0147",
		null,
		undefined,
	])("rejects %s", (input) => {
		expect(normalizeIndonesianPhone(input)).toBeNull();
		expect(isValidIndonesianPhone(input)).toBe(false);
	});
});
