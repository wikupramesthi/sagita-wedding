import { describe, expect, it, vi } from "vitest";
import {
	formatEventDate,
	formatEventDateInput,
	isPastEventDate,
	parseEventDate,
	todayEventDate,
} from "../src/lib/utils/eventDate.js";

describe("event date parsing", () => {
	it.each([
		["10-12-2026", "2026-12-10"],
		["10/12/2026", "2026-12-10"],
		["10.12.2026", "2026-12-10"],
		["10 des 2026", "2026-12-10"],
		["10 desember 2026", "2026-12-10"],
		["10 Dec 2026", "2026-12-10"],
		["December 10, 2026", "2026-12-10"],
		["2026-12-10", "2026-12-10"],
		["29-02-2028", "2028-02-29"],
		["29 Feb 2028", "2028-02-29"],
	])("parses %s", (input, expected) => {
		expect(parseEventDate(input)).toBe(expected);
	});

	it.each([
		"31-02-2026",
		"10-13-2026",
		"32 Desember 2026",
		"29-02-2027",
		"2027-02-29",
		"31-04-2027",
	])("rejects invalid date %s", (input) => {
		expect(parseEventDate(input)).toBeUndefined();
	});

	it("formats normalized dates for display", () => {
		expect(formatEventDateInput("10 desember 2026")).toBe("10-12-2026");
		expect(formatEventDate("2026-12-10", "id")).toBe("10 Desember 2026");
	});

	it("uses the Asia/Jakarta calendar day for today and past checks", () => {
		vi.useFakeTimers();
		try {
			vi.setSystemTime(new Date("2026-03-10T16:30:00.000Z"));
			expect(todayEventDate()).toBe("2026-03-10");
			expect(isPastEventDate("2026-03-10")).toBe(false);
			expect(isPastEventDate("2026-03-09")).toBe(true);
			vi.setSystemTime(new Date("2026-03-10T18:30:00.000Z"));
			expect(todayEventDate()).toBe("2026-03-11");
			expect(isPastEventDate("2026-03-10")).toBe(true);
		} finally {
			vi.useRealTimers();
		}
	});
});
