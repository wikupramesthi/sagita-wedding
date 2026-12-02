import { todayEventDate } from "../../utils/eventDate.js";

export function showDatePickerElement(
	form: Element | null,
	input: Element | null,
): void {
	if (!(form instanceof HTMLFormElement)) return;
	if (!(input instanceof HTMLInputElement)) return;
	input.min = todayEventDate();
	form.classList.remove("hidden");
}

export function hideDatePickerElement(form: Element | null): void {
	form?.classList.add("hidden");
}

export function datePickerIsVisible(form: Element | null): boolean {
	return form instanceof HTMLElement && !form.classList.contains("hidden");
}
