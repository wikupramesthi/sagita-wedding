import { detectTopics, type TopicAliases } from "../../services/sitaNlu.js";
import { topicAliasesFromPayload } from "../../services/sitaTopicAliases.js";
import {
	formatEventDate,
	formatEventDateInput,
	isPastEventDate,
	parseEventDate,
} from "../../utils/eventDate.js";
import { normalizeIndonesianPhone } from "../../utils/phone.js";
import { sanitizeSitaQuerySample } from "../../utils/sitaQuery.js";
import { hashSitaQuestion } from "../telemetry.js";
import {
	hideDatePickerElement,
	showDatePickerElement,
} from "./sitaChatDatePicker.js";
import {
	appendChatHistory,
	CHAT_HISTORY_KEY,
	clearChatHistory,
	readChatHistory,
} from "./sitaChatHistory.js";
import {
	isShortlistHref,
	MAX_SHORTLIST_ITEMS,
	persistSavedPackages,
	readSavedPackages,
	sameSavedPackage,
	savedPackageKind,
} from "./sitaChatShortlist.js";
import {
	type ChatCard,
	type ChatClarify,
	type ChatResult,
	type ChatSource,
	type ChatSuggestion,
	type ChatTopic,
	isChatCard,
	isChatClarify,
	isChatSource,
	isChatSuggestion,
	isChatTopic,
	type SavedPackage,
	type SavedPackageMeta,
	type StoredChatMessage,
} from "./sitaChatTypes.js";

(() => {
	const widget = document.getElementById("sitaChatWidget");
	const toggle = document.getElementById("sitaChatToggle");
	const panel = document.getElementById("sitaChatPanel");
	const closeButton = document.getElementById("sitaChatClose");
	const resetButton = document.getElementById("sitaChatReset");
	const onboarding = document.getElementById("sitaChatOnboarding");
	const choices = document.getElementById("sitaChatChoices");
	const leadForm = document.getElementById("sitaChatLead");
	const composer = document.getElementById("sitaChatComposer");
	const input = document.getElementById("sitaChatInput");
	const messages = document.getElementById("sitaChatMessages");
	const dateForm = document.getElementById("sitaChatDatePicker");
	const dateInput = document.getElementById("sitaChatDateInput");
	const badge = document.getElementById("sitaChatBadge");
	const shortlistPanel = document.getElementById("sitaChatShortlist");
	const shortlistToggle = document.getElementById("sitaChatShortlistToggle");
	const shortlistToggleLabel = document.getElementById(
		"sitaChatShortlistToggleLabel",
	);
	const shortlistList = document.getElementById("sitaChatShortlistList");
	const shortlistCompareButton = document.getElementById(
		"sitaChatShortlistCompare",
	);
	const shortlistContactButton = document.getElementById(
		"sitaChatShortlistContact",
	);
	const shortlistClearButton = document.getElementById(
		"sitaChatShortlistClear",
	);
	const shortlistExportButton = document.getElementById(
		"sitaChatShortlistExport",
	);
	const compareView = document.getElementById("sitaChatShortlistCompareView");
	const compareTable = document.getElementById("sitaChatCompareTable");
	const guideSkipButton = document.getElementById("sitaChatGuideSkip");
	const scrollNewButton = document.getElementById("sitaChatScrollNew");

	if (!(widget instanceof HTMLElement)) return;
	if (!(toggle instanceof HTMLButtonElement)) return;
	if (!panel) return;
	if (!(closeButton instanceof HTMLButtonElement)) return;
	if (!choices) return;
	if (!(leadForm instanceof HTMLFormElement)) return;
	if (!(composer instanceof HTMLFormElement)) return;
	if (!(input instanceof HTMLInputElement) && input?.tagName !== "TEXTAREA") {
		return;
	}
	if (!messages) return;

	const chatWidget = widget;
	const chatToggle = toggle;
	const chatPanel = panel;
	const chatCloseButton = closeButton;
	const chatChoices = choices;
	const chatLeadForm = leadForm;
	const chatComposer = composer;
	const chatInput = input as HTMLInputElement | HTMLTextAreaElement;
	const chatMessages = messages;
	const chatScrollNew =
		scrollNewButton instanceof HTMLButtonElement ? scrollNewButton : null;
	const DRAFT_KEY = "sita-chat-draft-v1";
	const NEAR_BOTTOM_PX = 96;
	const MAX_VISIBLE_CARDS = 3;
	const visibleChoiceLabels = new Set(
		[...chatChoices.querySelectorAll<HTMLButtonElement>("button")].map(
			(button) => button.textContent?.trim().toLocaleLowerCase() || "",
		),
	);

	const locale = chatWidget.dataset.locale === "en" ? "en" : "id";
	type GuideStep = "date" | "city" | "budget" | "guests";
	interface ChatCriteria {
		budgetLimit?: number;
		guestCount?: number;
		city?: string;
		eventDate?: string;
		vendorCategory?: string;
	}
	const copy = {
		id: {
			you: "Kamu",
			sita: "Sita",
			contact:
				"Silakan isi nama dan nomor WhatsApp untuk menyiapkan pesan ke admin Sagita.",
			whatsapp: "Lanjut ke WhatsApp",
			handoff:
				"Pesan sudah disiapkan. Kirim melalui WhatsApp untuk menghubungi tim Sagita; waktu balasan dapat berbeda.",
			handoffUnsaved:
				"Pesan sudah disiapkan, tetapi belum tersimpan otomatis di sistem. Silakan kirim melalui WhatsApp agar tim Sagita menerimanya.",
			savePackage: "Simpan paket",
			removePackage: "Hapus paket",
			saveVenue: "Simpan venue",
			removeVenue: "Hapus venue",
			saveVendor: "Simpan vendor",
			removeVendor: "Hapus vendor",
			saveItem: "Simpan pilihan",
			removeItem: "Hapus pilihan",
			shareShortlist: (count: number) => `Bagikan shortlist (${count})`,
			shortlistContact: "Bagikan shortlist ke admin",
			shortlistPrompt: "Saya ingin konsultasi tentang pilihan berikut:",
			shortlistSaved: "Pilihan disimpan di shortlist perangkat ini.",
			shortlistRemoved:
				"Pilihan dihapus dari shortlist. Kamu bisa mengurungkannya.",
			shortlistCleared: "Shortlist dikosongkan. Kamu bisa mengurungkannya.",
			shortlistUndo: "Urungkan",
			shortlistRestored: "Pilihan dikembalikan ke shortlist.",
			shortlistExport: "Unduh teks",
			shortlistExported: "File shortlist diunduh.",
			shortlistUndoUnavailable:
				"Pilihan ini sudah berubah, jadi tidak bisa diurungkan.",
			shortlistExportTitle: "Shortlist Sagita Wedding",
			shortlistTitle: "Shortlist kamu",
			shortlistToggle: (count: number) => `Shortlist (${count})`,
			shortlistEmpty: "Belum ada pilihan yang disimpan.",
			shortlistRemove: "Hapus",
			shortlistCompare: "Bandingkan",
			shortlistClear: "Kosongkan",
			shortlistKindPackage: "Paket",
			shortlistKindVenue: "Venue",
			shortlistKindVendor: "Vendor",
			shortlistKindOther: "Pilihan",
			compareTitle: "Perbandingan pilihan",
			compareType: "Jenis",
			comparePrice: "Harga",
			compareCapacity: "Kapasitas",
			compareSummary: "Ringkasan",
			compareEmpty: "Simpan minimal dua pilihan untuk membandingkan.",
			compareClose: "Tutup perbandingan",
			compareAsk: "Tanya Sita",
			shortlistUnavailable:
				"Shortlist tidak dapat disimpan di perangkat ini. Coba lagi atau hubungi admin.",
			invalidContact:
				"Periksa nama, nomor WhatsApp, dan persetujuan kamu terlebih dahulu.",
			invalidPhone:
				"Nomor WhatsApp tidak valid. Gunakan format 08xx-xxxx-xxxx.",
			invalidLink:
				"Link WhatsApp belum tersedia. Silakan gunakan tombol WhatsApp di halaman.",
			empty: "Tulis pertanyaan terlebih dahulu.",
			loading: "Sedang mencari informasi di data Sagita…",
			unavailable:
				"Data Sagita sedang tidak dapat diakses. Coba lagi sebentar atau hubungi admin melalui WhatsApp.",
			rateLimited:
				"Terlalu banyak pertanyaan dalam satu menit. Aku jeda sebentar, ya.",
			rateLimitedRetry: (seconds: number) =>
				`Bisa kirim lagi dalam ${seconds} detik.`,
			skipped: "Baik, kamu bisa melanjutkan pertanyaan kapan saja.",
			reset: "Riwayat dan kriteria sudah dihapus.",
			retry: "Coba lagi",
			guideStart:
				"Aku bantu susun rencanamu lewat 4 pertanyaan singkat: tanggal, kota, anggaran, dan jumlah tamu.",
			guideDate:
				"Kapan rencana acaranya? Bisa tulis 10-12-2026, 10 Des 2026, atau 10 Desember 2026.",
			guideSkip: "Lewati langkah ini",
			newTopic:
				"Topik baru dimulai. Kriteria sebelumnya sudah direset, shortlist tetap tersimpan.",
			showAllCards: (total: number) => `Lihat semua ${total} pilihan`,
			pastDate:
				"Tanggal tersebut sudah lewat. Silakan pilih tanggal acara lain.",
			lowConfidence:
				"Informasi ini belum cukup terverifikasi. Hubungi admin untuk memastikan.",
			confirmWithAdmin: "Konfirmasi ke admin",
			copyAnswer: "Salin jawaban",
			copied: "Jawaban disalin.",
			followUpPackages1: "Harga paket terendah",
			followUpPackages2: "Paket untuk 200 tamu",
			followUpVenues1: "Venue apa yang tersedia",
			followUpVenues2: "Jauh dari lokasi Anda?",
			followUpVendors1: "Vendor dekorasi apa",
			followUpVendors2: "Fotografer mana yang tersedia",
			followUpServices1: "Bisa konsultasi perencanaan pernikahan?",
			followUpServices2: "Cara booking?",
			followUpBooking1: "Kapan tanggal acaranya?",
			guideCity: "Di kota mana acaranya?",
			guideBudget: "Berapa perkiraan anggaran maksimalmu? Contoh: 100 juta.",
			guideGuests: "Berapa perkiraan jumlah tamu? Contoh: 150 tamu.",
			guideDone:
				"Siap, ini ringkasan kebutuhanmu. Aku carikan pilihan yang paling relevan.",
			guideInvalid:
				"Belum terbaca, ya. Coba jawab dengan contoh format yang aku berikan.",
			pickDate: "Pilih tanggal acara",
			checkDate: "Cek ketersediaan",
			invalidDate: "Pilih tanggal yang valid dan belum lewat.",
		},
		en: {
			you: "You",
			sita: "Sita",
			contact:
				"Enter your name and WhatsApp number to prepare a message for the Sagita team.",
			whatsapp: "Continue to WhatsApp",
			handoff:
				"Your message is ready. Send it through WhatsApp to contact the Sagita team; response times may vary.",
			handoffUnsaved:
				"Your message is ready, but it could not be saved automatically. Please send it through WhatsApp so the Sagita team receives it.",
			savePackage: "Save package",
			removePackage: "Remove package",
			saveVenue: "Save venue",
			removeVenue: "Remove venue",
			saveVendor: "Save vendor",
			removeVendor: "Remove vendor",
			saveItem: "Save selection",
			removeItem: "Remove selection",
			shareShortlist: (count: number) => `Share shortlist (${count})`,
			shortlistContact: "Share shortlist with the team",
			shortlistPrompt: "I'd like to discuss these selections:",
			shortlistSaved: "Selection saved to this device's shortlist.",
			shortlistRemoved:
				"Selection removed from the shortlist. You can undo this.",
			shortlistCleared: "Shortlist cleared. You can undo this.",
			shortlistUndo: "Undo",
			shortlistRestored: "Selection restored to the shortlist.",
			shortlistExport: "Download text",
			shortlistExported: "Shortlist file downloaded.",
			shortlistUndoUnavailable:
				"That selection has changed, so it can no longer be undone.",
			shortlistExportTitle: "Sagita Wedding shortlist",
			shortlistTitle: "Your shortlist",
			shortlistToggle: (count: number) => `Shortlist (${count})`,
			shortlistEmpty: "No selections saved yet.",
			shortlistRemove: "Remove",
			shortlistCompare: "Compare",
			shortlistClear: "Clear",
			shortlistKindPackage: "Package",
			shortlistKindVenue: "Venue",
			shortlistKindVendor: "Vendor",
			shortlistKindOther: "Selection",
			compareTitle: "Selection comparison",
			compareType: "Type",
			comparePrice: "Price",
			compareCapacity: "Capacity",
			compareSummary: "Summary",
			compareEmpty: "Save at least two selections to compare them.",
			compareClose: "Close comparison",
			compareAsk: "Ask Sita",
			shortlistUnavailable:
				"Shortlist could not be saved on this device. Try again or contact the team.",
			invalidContact:
				"Check your name, WhatsApp number, and consent before continuing.",
			invalidPhone:
				"That WhatsApp number looks invalid. Use the 08xx-xxxx-xxxx format.",
			invalidLink:
				"The WhatsApp link is unavailable. Please use the WhatsApp button on the page.",
			empty: "Please enter a question first.",
			loading: "Searching Sagita data…",
			unavailable:
				"Sagita data is temporarily unavailable. Try again or contact the team on WhatsApp.",
			rateLimited: "Too many questions in one minute. I'll take a short break.",
			rateLimitedRetry: (seconds: number) =>
				`You can send again in ${seconds} seconds.`,
			skipped: "No problem. You can continue asking questions anytime.",
			reset: "History and criteria have been cleared.",
			retry: "Try again",
			guideStart:
				"Let me build your plan with 4 quick questions: date, city, budget, and guest count.",
			guideDate:
				"When is the event? You can write 10-12-2026, 10 Dec 2026, or December 10, 2026.",
			guideSkip: "Skip this step",
			newTopic:
				"Started a new topic. Previous criteria were reset, your shortlist is still saved.",
			showAllCards: (total: number) => `Show all ${total} options`,
			pastDate:
				"That date has already passed. Please choose another event date.",
			lowConfidence:
				"This information could not be verified confidently. Contact the team to confirm.",
			confirmWithAdmin: "Confirm with the team",
			copyAnswer: "Copy answer",
			copied: "Answer copied.",
			followUpPackages1: "Lowest package price",
			followUpPackages2: "Package for 200 guests",
			followUpVenues1: "Which venues are available",
			followUpVenues2: "How far is your location from them?",
			followUpVendors1: "Which decor vendors are available",
			followUpVendors2: "Which photographer is available",
			followUpServices1: "Can I discuss wedding planning?",
			followUpServices2: "How do I book?",
			followUpBooking1: "When is your event?",
			guideCity: "Which city will the event be in?",
			guideBudget:
				"What is your approximate maximum budget? For example: 100 million.",
			guideGuests: "How many guests do you expect? For example: 150 guests.",
			guideDone:
				"Great, here's your requirements summary. I'll find the most relevant options.",
			guideInvalid: "I couldn't read that. Please use the example format.",
			pickDate: "Choose an event date",
			checkDate: "Check availability",
			invalidDate: "Choose a valid future date.",
		},
	}[locale];

	let returnFocus: HTMLElement = chatToggle;
	let selectedQuestion = "";
	let lastFailedQuestion = "";
	let activeTopic: ChatTopic | undefined;
	let guideStep: GuideStep | null = null;
	const activeCriteria: ChatCriteria = {};
	let isSending = false;
	let rateLimitedUntil = 0;
	const minimumTypingDuration = 1200;
	let turnCounter = 0;
	let unreadCount = 0;
	let savedPackages = readSavedPackages();
	let shortlistUndo: SavedPackage[] | null = null;

	function shortlistExportText(): string {
		const lines = [copy.shortlistExportTitle, ""];
		savedPackages.forEach((item, index) => {
			const details = [
				shortlistKindLabel(item.href),
				item.meta?.price,
				item.meta?.capacity,
			]
				.filter(Boolean)
				.join(" · ");
			lines.push(
				`${index + 1}. ${item.title}${details ? ` (${details})` : ""}`,
			);
			try {
				lines.push(new URL(item.href, window.location.origin).href);
			} catch {
				lines.push(item.href);
			}
			if (item.meta?.description) lines.push(item.meta.description);
		});
		return lines.join("\n");
	}

	function exportShortlist(): void {
		if (!savedPackages.length) return;
		const anchor = document.createElement("a");
		anchor.href = `data:text/plain;charset=utf-8,${encodeURIComponent(
			shortlistExportText(),
		)}`;
		anchor.download = "sita-shortlist.txt";
		anchor.rel = "noopener";
		document.body.append(anchor);
		anchor.click();
		anchor.remove();
		addMessage(copy.sita, copy.shortlistExported);
	}

	function showShortlistUndo(text: string): void {
		const bubble = addMessage(copy.sita, text);
		const button = document.createElement("button");
		button.type = "button";
		button.className = "sita-chat-undo";
		button.dataset.sitaShortlistUndo = "true";
		button.textContent = copy.shortlistUndo;
		bubble.append(button);
	}

	function undoShortlistChange(): void {
		if (!shortlistUndo) {
			addMessage(copy.sita, copy.shortlistUndoUnavailable);
			return;
		}
		savedPackages = shortlistUndo;
		shortlistUndo = null;
		if (!persistShortlist()) {
			addMessage(copy.sita, copy.shortlistUnavailable);
			return;
		}
		renderShortlist();
		addMessage(copy.sita, copy.shortlistRestored);
	}

	const readHistory = readChatHistory;
	const appendHistory = appendChatHistory;

	function persistShortlist(): boolean {
		return persistSavedPackages(savedPackages);
	}

	function renderShortlistShareButton(): void {
		const current = chatChoices.querySelector<HTMLButtonElement>(
			"[data-sita-share-shortlist]",
		);
		if (!savedPackages.length) {
			current?.remove();
			return;
		}
		const button = current ?? document.createElement("button");
		button.type = "button";
		button.className = "sita-chat-shortlist-share";
		button.dataset.sitaShareShortlist = "true";
		button.textContent = copy.shareShortlist(savedPackages.length);
		if (!current) chatChoices.append(button);
	}

	function shortlistLabels(href: string): {
		save: string;
		remove: string;
	} {
		const kind = savedPackageKind(href);
		if (kind === "venue") {
			return { save: copy.saveVenue, remove: copy.removeVenue };
		}
		if (kind === "vendor") {
			return { save: copy.saveVendor, remove: copy.removeVendor };
		}
		if (kind === "package") {
			return { save: copy.savePackage, remove: copy.removePackage };
		}
		return { save: copy.saveItem, remove: copy.removeItem };
	}

	function setShortlistOpen(open: boolean): void {
		shortlistPanel?.classList.toggle("hidden", !open);
		shortlistToggle?.setAttribute("aria-expanded", String(open));
		if (open) renderShortlist();
	}

	function shortlistTopic(): ChatTopic {
		const firstHref = savedPackages[0]?.href ?? "";
		if (firstHref.startsWith("/venues")) return "venues";
		if (firstHref.startsWith("/vendors")) return "vendors";
		return "packages";
	}

	function shortlistKindLabel(href: string): string {
		const kind = savedPackageKind(href);
		if (kind === "package") return copy.shortlistKindPackage;
		if (kind === "venue") return copy.shortlistKindVenue;
		if (kind === "vendor") return copy.shortlistKindVendor;
		return copy.shortlistKindOther;
	}

	function savedMetaFromCard(card: ChatCard): SavedPackageMeta | undefined {
		const description = card.description.trim();
		if (!description) return undefined;
		const price = description.match(/(?:Rp|IDR)\s?[\d][\d.,]*/i)?.[0]?.trim();
		const capacity = description
			.match(/\d[\d.,]*\s*(?:tamu|guests?|orang|pax)\b/i)?.[0]
			?.trim();
		const meta: SavedPackageMeta = { description: description.slice(0, 240) };
		if (price) meta.price = price.slice(0, 40);
		if (capacity) meta.capacity = capacity.slice(0, 40);
		return meta;
	}

	function renderCompareTable(): void {
		if (!(compareTable instanceof HTMLElement)) return;
		compareTable.replaceChildren();
		if (savedPackages.length < 2) {
			const empty = document.createElement("p");
			empty.className = "sita-chat-compare__empty";
			empty.textContent = copy.compareEmpty;
			compareTable.append(empty);
			return;
		}

		const table = document.createElement("table");
		const caption = document.createElement("caption");
		caption.className = "sr-only";
		caption.textContent = copy.compareTitle;
		table.append(caption);

		const head = document.createElement("thead");
		const headRow = document.createElement("tr");
		const corner = document.createElement("th");
		corner.scope = "col";
		headRow.append(corner);
		for (const item of savedPackages) {
			const th = document.createElement("th");
			th.scope = "col";
			const link = document.createElement("a");
			link.href = item.href;
			link.textContent = item.title;
			th.append(link);
			headRow.append(th);
		}
		head.append(headRow);
		table.append(head);

		const rows: { label: string; value: (item: SavedPackage) => string }[] = [
			{
				label: copy.compareType,
				value: (item) => shortlistKindLabel(item.href),
			},
		];
		if (savedPackages.some((item) => item.meta?.price)) {
			rows.push({
				label: copy.comparePrice,
				value: (item) => item.meta?.price ?? "-",
			});
		}
		if (savedPackages.some((item) => item.meta?.capacity)) {
			rows.push({
				label: copy.compareCapacity,
				value: (item) => item.meta?.capacity ?? "-",
			});
		}
		if (savedPackages.some((item) => item.meta?.description)) {
			rows.push({
				label: copy.compareSummary,
				value: (item) => item.meta?.description ?? "-",
			});
		}

		const body = document.createElement("tbody");
		for (const row of rows) {
			const tr = document.createElement("tr");
			const th = document.createElement("th");
			th.scope = "row";
			th.textContent = row.label;
			tr.append(th);
			for (const item of savedPackages) {
				const td = document.createElement("td");
				td.textContent = row.value(item);
				tr.append(td);
			}
			body.append(tr);
		}
		table.append(body);
		compareTable.append(table);
	}

	function setCompareOpen(open: boolean): void {
		compareView?.classList.toggle("hidden", !open);
		if (open) renderCompareTable();
	}

	function shortlistComparePrompt(): string {
		const topic = shortlistTopic();
		const names = savedPackages.map((item) => item.title).join(" vs ");
		return topic === "venues"
			? locale === "id"
				? `Bandingkan venue ${names}`
				: `Compare venues ${names}`
			: topic === "vendors"
				? locale === "id"
					? `Bandingkan vendor ${names}`
					: `Compare vendors ${names}`
				: locale === "id"
					? `Bandingkan paket ${names}`
					: `Compare packages ${names}`;
	}

	function compareShortlist(): void {
		if (savedPackages.length < 2) return;
		setShortlistOpen(false);
		setCompareOpen(true);
	}

	function askSitaToCompareShortlist(): void {
		if (savedPackages.length < 2) return;
		const prompt = shortlistComparePrompt();
		setCompareOpen(false);
		void askSita(prompt, shortlistTopic());
	}

	function shareShortlistToAdmin(): void {
		if (!savedPackages.length) return;
		selectedQuestion = `${copy.shortlistPrompt} ${savedPackages
			.map((saved) => `${saved.title} (${window.location.origin}${saved.href})`)
			.join("; ")}`;
		activeTopic = shortlistTopic();
		setShortlistOpen(false);
		showContactForm(copy.shortlistContact);
	}

	function addFollowUpSuggestions(suggestions: ChatSuggestion[]): void {
		const topic = activeTopic;
		if (!topic) return;
		const followUps: ChatSuggestion[] =
			topic === "packages"
				? [{ label: copy.followUpPackages1 }, { label: copy.followUpPackages2 }]
				: topic === "venues"
					? [{ label: copy.followUpVenues1 }, { label: copy.followUpVenues2 }]
					: topic === "vendors"
						? [
								{ label: copy.followUpVendors1 },
								{ label: copy.followUpVendors2 },
							]
						: topic === "services"
							? [
									{ label: copy.followUpServices1 },
									{ label: copy.followUpServices2 },
								]
							: topic === "booking"
								? [{ label: copy.followUpBooking1 }]
								: [];
		for (const s of followUps) {
			if (
				!suggestions.some(
					(x) => x.label.trim().toLowerCase() === s.label.trim().toLowerCase(),
				)
			) {
				suggestions.push(s);
			}
		}
	}

	function renderShortlist(): void {
		renderShortlistShareButton();
		shortlistToggle?.classList.toggle("hidden", !savedPackages.length);
		if (shortlistToggleLabel) {
			shortlistToggleLabel.textContent = copy.shortlistToggle(
				savedPackages.length,
			);
		}
		if (!savedPackages.length) {
			shortlistPanel?.classList.add("hidden");
			compareView?.classList.add("hidden");
		} else if (savedPackages.length < 2) {
			setCompareOpen(false);
		}
		if (shortlistCompareButton instanceof HTMLButtonElement) {
			shortlistCompareButton.disabled = savedPackages.length < 2;
		}
		if (shortlistContactButton instanceof HTMLButtonElement) {
			shortlistContactButton.disabled = savedPackages.length < 1;
		}
		if (shortlistClearButton instanceof HTMLButtonElement) {
			shortlistClearButton.disabled = savedPackages.length < 1;
		}
		if (shortlistExportButton instanceof HTMLButtonElement) {
			shortlistExportButton.disabled = savedPackages.length < 1;
		}
		if (!(shortlistList instanceof HTMLElement)) return;
		shortlistList.replaceChildren();
		if (!savedPackages.length) {
			const empty = document.createElement("li");
			empty.className = "sita-chat-shortlist__empty";
			empty.textContent = copy.shortlistEmpty;
			shortlistList.append(empty);
			return;
		}
		for (const item of savedPackages) {
			const row = document.createElement("li");
			const link = document.createElement("a");
			link.href = item.href;
			link.textContent = item.title;
			const kind = document.createElement("span");
			kind.className = "sita-chat-shortlist__kind";
			kind.textContent = shortlistKindLabel(item.href);
			const remove = document.createElement("button");
			remove.type = "button";
			remove.dataset.sitaShortlistRemove = item.href;
			remove.dataset.sitaShortlistTitle = item.title;
			remove.textContent = copy.shortlistRemove;
			row.append(kind, link, remove);
			shortlistList.append(row);
		}
	}

	renderShortlist();

	function createTurnId(): string {
		turnCounter += 1;
		if (
			typeof crypto !== "undefined" &&
			typeof crypto.randomUUID === "function"
		) {
			return crypto.randomUUID();
		}
		return `turn-${Date.now()}-${turnCounter}`;
	}

	let topicAliasesCache: { aliases: TopicAliases; expiresAt: number } | null =
		null;

	async function dynamicTopicAliases(): Promise<TopicAliases> {
		if (topicAliasesCache && topicAliasesCache.expiresAt > Date.now()) {
			return topicAliasesCache.aliases;
		}
		try {
			const response = await fetch("/api/sita/knowledge", {
				headers: { Accept: "application/json" },
				cache: "no-store",
			});
			if (!response.ok) return {};
			const aliases = topicAliasesFromPayload(await response.json(), locale);
			topicAliasesCache = { aliases, expiresAt: Date.now() + 60_000 };
			return aliases;
		} catch {
			return {};
		}
	}

	async function topicFromQuestion(
		question: string,
	): Promise<ChatTopic | undefined> {
		return detectTopics(question, await dynamicTopicAliases()).primary;
	}

	function isContextualFollowUp(question: string): boolean {
		if (/^\s*(halo|hai|hi|makasih|terima kasih|thank you)\b/i.test(question)) {
			return false;
		}
		return (
			/\b(yang|itu|tersebut|di|buat|untuk|dengan|lebih|murah|mahal|termurah|termahal|budget|anggaran|tamu|orang|pax|bandingkan|kapasitas|maksimal|dibawah|bawah|under|below)\b|\d/i.test(
				question,
			) ||
			(Boolean(activeTopic) && question.trim().split(/\s+/).length <= 3)
		);
	}

	function parseAmount(value: string): number | undefined {
		let normalized = value.replace(/\s/g, "");
		const lastDot = normalized.lastIndexOf(".");
		const lastComma = normalized.lastIndexOf(",");
		if (lastDot >= 0 && lastComma >= 0) {
			normalized =
				lastComma > lastDot
					? normalized.replace(/\./g, "").replace(",", ".")
					: normalized.replace(/,/g, "");
		} else if (lastDot >= 0 || lastComma >= 0) {
			const separator = Math.max(lastDot, lastComma);
			const digitsAfter = normalized.length - separator - 1;
			if (
				normalized.indexOf(normalized[separator]) !== separator ||
				digitsAfter === 3
			) {
				normalized = normalized.replace(/[.,]/g, "");
			} else {
				normalized = normalized.replace(",", ".");
			}
		}
		const amount = Number(normalized);
		return Number.isFinite(amount) ? amount : undefined;
	}

	function parseBudgetLimit(question: string): number | undefined {
		const unitPattern = "(miliar|milyar|juta|jt|million|billion|ribu|rb|k)";
		const match =
			question.match(
				new RegExp(
					`\\b(?:rp|idr)\\.?\\s*([\\d][\\d.,]*)\\s*${unitPattern}?`,
					"i",
				),
			) ||
			question.match(
				new RegExp(
					`\\b(?:budget|anggaran|bujet|maksimal|max(?:imum)?|di\\s*bawah|bawah|under|below)\\b[^0-9]{0,20}([\\d][\\d.,]*)\\s*${unitPattern}?`,
					"i",
				),
			) ||
			question.match(new RegExp(`([\\d][\\d.,]*)\\s*${unitPattern}\\b`, "i"));
		if (!match) return undefined;
		const amount = parseAmount(match[1]);
		if (amount === undefined) return undefined;
		const unit = match[2]?.toLowerCase();
		const multiplier =
			unit === "miliar" || unit === "milyar" || unit === "billion"
				? 1_000_000_000
				: unit === "juta" || unit === "jt" || unit === "million"
					? 1_000_000
					: unit === "ribu" || unit === "rb" || unit === "k"
						? 1_000
						: 1;
		const budgetLimit = amount * multiplier;
		return Number.isFinite(budgetLimit) && budgetLimit <= 1_000_000_000_000
			? budgetLimit
			: undefined;
	}

	function parseGuestCount(question: string): number | undefined {
		const match =
			question.match(/\b([\d][\d.,]*)\s*(?:orang|tamu|guests?|pax)\b/i) ||
			question.match(/\b(?:tamu|guests?|pax)\s*([\d][\d.,]*)\b/i);
		if (!match) return undefined;
		const count = Number(match[1].replace(/\D/g, ""));
		return Number.isSafeInteger(count) && count > 0 && count <= 100_000
			? count
			: undefined;
	}

	function parseCity(question: string): string | undefined {
		const match = question.match(
			/\b(?:di|kota)\s+([A-Za-z][A-Za-z\s-]{1,60})/i,
		);
		let city = match?.[1];
		if (!city && activeTopic === "venues") {
			city = question
				.replace(/^\s*(?:venue|venues|lokasi|tempat|kota|yang)\b/i, "")
				.trim();
		}
		if (!city) return undefined;
		const candidate = city
			.split(
				/[,;.!?]|\b(?:untuk|tanggal|tamu|orang|pax|anggaran|budget|dengan|date|guests?)\b|(?=\d)/i,
			)[0]
			.trim()
			.split(/\s+/)
			.slice(0, 3)
			.join(" ");
		if (
			candidate.length < 3 ||
			/\b(ini|itu|tersebut|lebih|murah|mahal|termurah|termahal|besok|hari|layanan|wo|organizer|booking|paket|vendor|admin|harga|biaya|konsultasi|cara|halo|hai|makasih|terima|kasih|iya|oke|cocok|rekomendasi|gedung|bawah|atas|depan|belakang|sini|sana|situ|bulan|minggu|tahun)\b/i.test(
				candidate,
			)
		) {
			return undefined;
		}
		return candidate;
	}

	function parseVendorCategory(question: string): string | undefined {
		if (/\b(catering|katering)\b/i.test(question)) return "Catering";
		if (/\b(dekor|dekorasi|decoration)\b/i.test(question)) return "Dekorasi";
		if (/\b(fotografi|fotografer|photography|photographer)\b/i.test(question)) {
			return "Fotografi";
		}
		if (/\b(makeup|mua|rias)\b/i.test(question)) return "Makeup dan rias";
		if (/\b(dj|band|musik|music|hiburan|entertainment)\b/i.test(question)) {
			return "Hiburan";
		}
		return undefined;
	}

	function criteriaSummary(): string[] {
		const labels =
			locale === "id"
				? {
						summary: "Ringkasan kebutuhan:",
						topic: "Topik",
						budget: "Anggaran maksimal",
						guests: "Jumlah tamu",
						city: "Kota",
						date: "Tanggal acara",
						vendor: "Kategori vendor",
					}
				: {
						summary: "Requirements summary:",
						topic: "Topic",
						budget: "Maximum budget",
						guests: "Guest count",
						city: "City",
						date: "Event date",
						vendor: "Vendor category",
					};
		const lines = [labels.summary];
		if (activeTopic) {
			lines.push(`${labels.topic}: ${activeTopic}`);
		}
		if (activeCriteria.budgetLimit !== undefined) {
			lines.push(
				`${labels.budget}: ${new Intl.NumberFormat(locale === "id" ? "id-ID" : "en-US").format(activeCriteria.budgetLimit)}`,
			);
		}
		if (activeCriteria.guestCount !== undefined) {
			lines.push(`${labels.guests}: ${activeCriteria.guestCount}`);
		}
		if (activeCriteria.city)
			lines.push(`${labels.city}: ${activeCriteria.city}`);
		if (activeCriteria.eventDate) {
			lines.push(
				`${labels.date}: ${formatEventDate(activeCriteria.eventDate, locale)}`,
			);
		}
		if (activeCriteria.vendorCategory) {
			lines.push(`${labels.vendor}: ${activeCriteria.vendorCategory}`);
		}
		return lines.length > 1 ? lines : [];
	}

	function leadScore(): number {
		let score = 10;
		if (activeTopic) score += 5;
		if (activeCriteria.eventDate) {
			score += 20;
			const eventDate = new Date(`${activeCriteria.eventDate}T00:00:00Z`);
			const days = (eventDate.getTime() - Date.now()) / 86_400_000;
			if (Number.isFinite(days) && days >= 0 && days <= 365) score += 10;
		}
		if (activeCriteria.budgetLimit !== undefined) score += 20;
		if (activeCriteria.guestCount !== undefined) score += 15;
		if (activeCriteria.city) score += 15;
		if (activeCriteria.vendorCategory) score += 5;
		return Math.min(score, 100);
	}

	const guideOrder: GuideStep[] = ["date", "city", "budget", "guests"];

	function guidePrompt(step: GuideStep): string {
		const question =
			step === "date"
				? copy.guideDate
				: step === "city"
					? copy.guideCity
					: step === "budget"
						? copy.guideBudget
						: copy.guideGuests;
		const position = guideOrder.indexOf(step) + 1;
		const progress =
			locale === "id"
				? `Langkah ${position} dari ${guideOrder.length}`
				: `Step ${position} of ${guideOrder.length}`;
		return `${progress} · ${question}`;
	}

	function setGuideSkipVisible(visible: boolean): void {
		guideSkipButton?.classList.toggle("hidden", !visible);
	}

	function isBookingIntent(value: string): boolean {
		return /^(?:cara booking|bagaimana cara booking|booking|how to book|booking process)\??$/i.test(
			value.trim(),
		);
	}

	function startGuide(): void {
		guideStep = "date";
		activeTopic = "packages";
		selectedQuestion =
			locale === "id"
				? "Saya ingin booking paket pernikahan"
				: "I want to book a wedding package";
		hideLeadForm();
		showDatePicker();
		onboarding?.classList.add("hidden");
		setGuideSkipVisible(true);
		addMessage(copy.you, selectedQuestion);
		addMessage(copy.sita, `${copy.guideStart}\n${guidePrompt("date")}`);
		chatInput.focus();
	}

	function skipGuideStep(): void {
		if (!guideStep) return;
		addMessage(copy.you, copy.guideSkip);
		if (guideStep === "date") {
			hideDatePicker();
			guideStep = "city";
		} else if (guideStep === "city") {
			guideStep = "budget";
		} else if (guideStep === "budget") {
			guideStep = "guests";
		} else {
			finishGuide();
			return;
		}
		addMessage(copy.sita, guidePrompt(guideStep));
		chatInput.focus();
	}

	function finishGuide(): void {
		guideStep = null;
		setGuideSkipVisible(false);
		const parts = [
			locale === "id"
				? "Rekomendasikan paket pernikahan"
				: "Recommend wedding packages",
		];
		if (activeCriteria.eventDate) {
			parts.push(
				locale === "id"
					? `untuk tanggal ${activeCriteria.eventDate}`
					: `for ${activeCriteria.eventDate}`,
			);
		}
		if (activeCriteria.city) {
			parts.push(
				locale === "id"
					? `di ${activeCriteria.city}`
					: `in ${activeCriteria.city}`,
			);
		}
		if (activeCriteria.guestCount !== undefined) {
			parts.push(
				`${activeCriteria.guestCount} ${locale === "id" ? "tamu" : "guests"}`,
			);
		}
		if (activeCriteria.budgetLimit !== undefined) {
			const budget = new Intl.NumberFormat(
				locale === "id" ? "id-ID" : "en-US",
			).format(activeCriteria.budgetLimit);
			parts.push(
				locale === "id"
					? `dengan budget maksimal ${budget}`
					: `with a maximum budget of ${budget}`,
			);
		}
		const summary = criteriaSummary();
		addMessage(
			copy.sita,
			summary.length
				? `${copy.guideDone}\n${summary.join("\n")}`
				: copy.guideDone,
		);
		void askSita(parts.join(" "), "packages", false);
	}

	function handleGuideAnswer(answer: string): void {
		if (!guideStep) return;
		const value = answer.trim();
		if (guideStep === "date") {
			const date = parseEventDate(value);
			if (!date) {
				askAgain();
				return;
			}
			if (isPastEventDate(date)) {
				addMessage(copy.sita, `${copy.pastDate}\n${copy.guideDate}`);
				return;
			}
			activeCriteria.eventDate = date;
			guideStep = "city";
			hideDatePicker();
		} else if (guideStep === "city") {
			const cityInput = /^(?:di|kota|in|at)\s+/i.test(value)
				? value
				: `di ${value}`;
			const city = parseCity(cityInput);
			if (!city) {
				askAgain();
				return;
			}
			activeCriteria.city = city;
			guideStep = "budget";
		} else if (guideStep === "budget") {
			const budget =
				parseBudgetLimit(value) ??
				(/^\s*[\d.,]+\s*$/.test(value) ? parseAmount(value) : undefined);
			if (
				budget === undefined ||
				!Number.isFinite(budget) ||
				budget <= 0 ||
				budget > 1_000_000_000_000
			) {
				askAgain();
				return;
			}
			activeCriteria.budgetLimit = budget;
			guideStep = "guests";
		} else {
			const guestInput =
				/\d/.test(value) && !/\b(?:tamu|guests?|orang|pax)\b/i.test(value)
					? `${value} tamu`
					: value;
			const guests = parseGuestCount(guestInput);
			if (!guests) {
				askAgain();
				return;
			}
			activeCriteria.guestCount = guests;
			finishGuide();
			return;
		}
		addMessage(copy.sita, guidePrompt(guideStep));
	}

	function askAgain(): void {
		if (!guideStep) return;
		addMessage(copy.sita, `${copy.guideInvalid}\n${guidePrompt(guideStep)}`);
	}

	function isSafeCardUrl(value: string): boolean {
		if (value.includes("\\")) return false;
		if (value.startsWith("/") && !value.startsWith("//")) {
			try {
				return (
					new URL(value, window.location.href).origin === window.location.origin
				);
			} catch {
				return false;
			}
		}
		try {
			return ["http:", "https:"].includes(new URL(value).protocol);
		} catch {
			return false;
		}
	}

	function prefersReducedMotion(): boolean {
		try {
			return window.matchMedia("(prefers-reduced-motion: reduce)").matches;
		} catch {
			return false;
		}
	}

	function scrollMessageToTop(message: HTMLElement): void {
		const containerTop = chatMessages.getBoundingClientRect().top;
		const messageTop = message.getBoundingClientRect().top;
		const paddingTop =
			Number.parseFloat(window.getComputedStyle(chatMessages).paddingTop) || 0;
		chatMessages.scrollTop += messageTop - containerTop - paddingTop;
	}

	function scrollToLatestAnswer(): void {
		const answers = chatMessages.querySelectorAll<HTMLElement>(
			".sita-chat-message--assistant",
		);
		const latestAnswer = answers.item(answers.length - 1);
		if (latestAnswer) scrollMessageToTop(latestAnswer);
	}

	function isNearBottom(): boolean {
		return (
			chatMessages.scrollHeight -
				chatMessages.scrollTop -
				chatMessages.clientHeight <=
			NEAR_BOTTOM_PX
		);
	}

	function setScrollNewVisible(visible: boolean): void {
		chatScrollNew?.classList.toggle("hidden", !visible);
	}

	function scrollChatToBottom(): void {
		chatMessages.scrollTop = chatMessages.scrollHeight;
		setScrollNewVisible(false);
	}

	function autoGrowInput(): void {
		if (chatInput.tagName !== "TEXTAREA") return;
		const textarea = chatInput as HTMLTextAreaElement;
		textarea.style.height = "auto";
		const maxHeight = 120;
		textarea.style.height = `${Math.min(textarea.scrollHeight, maxHeight)}px`;
		textarea.style.overflowY =
			textarea.scrollHeight > maxHeight ? "auto" : "hidden";
	}

	function saveDraft(): void {
		try {
			const value = chatInput.value;
			if (value.trim()) localStorage.setItem(DRAFT_KEY, value.slice(0, 500));
			else localStorage.removeItem(DRAFT_KEY);
		} catch {
			/* ignore unavailable storage */
		}
	}

	function clearDraft(): void {
		try {
			localStorage.removeItem(DRAFT_KEY);
		} catch {
			/* ignore unavailable storage */
		}
	}

	function restoreDraft(): void {
		try {
			const draft = localStorage.getItem(DRAFT_KEY);
			if (draft && !chatInput.value) {
				chatInput.value = draft.slice(0, 500);
				autoGrowInput();
			}
		} catch {
			/* ignore unavailable storage */
		}
	}

	/**
	 * Menampilkan jawaban secara bertahap (efek streaming) tanpa mengubah
	 * kontrak API. Bila requestAnimationFrame tidak tersedia (mis. jsdom),
	 * teks langsung ditampilkan utuh.
	 */
	function streamText(node: HTMLElement, text: string): void {
		const raf =
			typeof window.requestAnimationFrame === "function"
				? window.requestAnimationFrame.bind(window)
				: null;
		if (!raf || prefersReducedMotion() || text.length < 40) {
			node.textContent = text;
			return;
		}
		const duration = Math.min(900, Math.max(320, text.length * 6));
		const start = Date.now();
		node.textContent = "";
		const step = () => {
			const progress = Math.min(1, (Date.now() - start) / duration);
			const count = Math.max(1, Math.floor(text.length * progress));
			node.textContent = text.slice(0, count);
			const answer = node.closest<HTMLElement>(".sita-chat-message--assistant");
			if (answer && !chatPanel.classList.contains("hidden")) {
				scrollMessageToTop(answer);
			} else {
				chatMessages.scrollTop = chatMessages.scrollHeight;
			}
			if (progress < 1) raf(step);
			else node.textContent = text;
		};
		raf(step);
	}

	function addMessage(
		sender: string,
		text: string,
		cards: ChatCard[] = [],
		link?: string,
		suggestions: ChatSuggestion[] = [],
		loading = false,
		clarify?: ChatClarify,
		persist = true,
		source?: ChatSource,
		stream = false,
		at?: number,
	): HTMLElement {
		const timestamp = at ?? Date.now();
		const stickToBottom =
			sender === copy.you ||
			loading ||
			chatPanel.classList.contains("hidden") ||
			isNearBottom();
		const bubble = document.createElement("article");
		bubble.className = "sita-chat-message";
		if (sender === copy.sita && !loading) {
			bubble.dataset.sitaTurnId = createTurnId();
			if (activeTopic) bubble.dataset.sitaTopic = activeTopic;
		}
		bubble.classList.add(
			sender === copy.you
				? "sita-chat-message--user"
				: "sita-chat-message--assistant",
		);

		const label = document.createElement("span");
		label.className = "sita-chat-message__sender sr-only";
		label.textContent = sender;
		bubble.append(label);

		const content = document.createElement("p");
		content.className = "sita-chat-message__text";
		if (loading) {
			bubble.classList.add("sita-chat-message--loading");
			content.classList.add("sita-chat-message__text--loading");
			const accessibleText = document.createElement("span");
			accessibleText.className = "sr-only";
			accessibleText.textContent = text;
			content.append(accessibleText);
			for (let index = 0; index < 3; index += 1) {
				const dot = document.createElement("span");
				dot.className = "sita-chat-loading-dot";
				dot.setAttribute("aria-hidden", "true");
				content.append(dot);
			}
		} else if (stream && sender === copy.sita) {
			streamText(content, text);
		} else {
			content.textContent = text;
		}
		bubble.append(content);

		if (clarify && !loading) {
			const clarifyGroup = document.createElement("div");
			clarifyGroup.className = "sita-chat-clarify";
			clarifyGroup.setAttribute("role", "group");
			clarifyGroup.setAttribute(
				"aria-label",
				locale === "id" ? "Jawaban singkat" : "Quick answers",
			);
			const question = document.createElement("p");
			question.className = "sita-chat-clarify__question";
			question.textContent = clarify.question;
			clarifyGroup.append(question);
			for (const option of clarify.options) {
				const button = document.createElement("button");
				button.type = "button";
				button.dataset.sitaClarify = option;
				button.textContent = option;
				clarifyGroup.append(button);
			}
			bubble.append(clarifyGroup);
		}

		if (cards.length) {
			bubble.classList.add("sita-chat-message--with-cards");
			const cardList = document.createElement("div");
			cardList.className = "sita-chat-cards";
			for (const [cardIndex, card] of cards.entries()) {
				const cardElement = document.createElement("article");
				cardElement.className = "sita-chat-card";
				if (cardIndex >= MAX_VISIBLE_CARDS) {
					cardElement.classList.add("sita-chat-card--hidden");
				}

				if (card.image && isSafeCardUrl(card.image)) {
					const image = document.createElement("img");
					image.src = card.image;
					image.alt = card.title;
					image.loading = "lazy";
					image.decoding = "async";
					image.addEventListener("error", () => image.remove(), {
						once: true,
					});
					cardElement.append(image);
				}

				const cardContent = document.createElement("div");
				cardContent.className = "sita-chat-card__content";
				const title = document.createElement("h3");
				title.textContent = card.title;
				cardContent.append(title);

				if (card.description) {
					const description = document.createElement("p");
					description.textContent = card.description;
					cardContent.append(description);
				}

				if (card.actions?.length) {
					const actions = document.createElement("div");
					actions.className = "sita-chat-card__actions";
					for (const [index, action] of card.actions.entries()) {
						if (!isSafeCardUrl(action.href)) continue;
						const cardLink = document.createElement("a");
						cardLink.className = "sita-chat-card__action";
						if (index > 0) {
							cardLink.classList.add("sita-chat-card__action--secondary");
						}
						cardLink.href = action.href;
						cardLink.textContent = action.label;
						if (action.href === "/formulir-konsultasi") {
							cardLink.addEventListener("click", () => {
								const topic = /\b(wo|wedding organizer|layanan)\b/i.test(
									selectedQuestion,
								)
									? "services"
									: activeTopic;
								try {
									sessionStorage.setItem(
										"sita-consultation-prefill",
										JSON.stringify({
											...(topic ? { topic } : {}),
											criteria: activeCriteria,
										}),
									);
								} catch (error) {
									console.error(
										"Could not save Sita consultation criteria",
										error,
									);
								}
							});
						}
						if (/^https?:\/\//i.test(action.href)) {
							cardLink.target = "_blank";
							cardLink.rel = "noopener noreferrer";
						}
						actions.append(cardLink);
					}
					if (actions.childElementCount) cardContent.append(actions);
				}

				const shortlistHref = card.actions?.find((action) =>
					isShortlistHref(action.href),
				)?.href;
				if (shortlistHref) {
					const meta = savedMetaFromCard(card);
					const candidate: SavedPackage = {
						title: card.title.trim().slice(0, 120),
						href: shortlistHref,
						...(meta ? { meta } : {}),
					};
					const isSaved = savedPackages.some((saved) =>
						sameSavedPackage(saved, candidate),
					);
					const labels = shortlistLabels(shortlistHref);
					const saveButton = document.createElement("button");
					saveButton.type = "button";
					saveButton.className = "sita-chat-card__save";
					saveButton.dataset.sitaShortlistSave = shortlistHref;
					saveButton.setAttribute("aria-pressed", String(isSaved));
					saveButton.textContent = isSaved ? labels.remove : labels.save;
					saveButton.addEventListener("click", () => {
						const previous = savedPackages;
						const existing = previous.some((saved) =>
							sameSavedPackage(saved, candidate),
						);
						savedPackages = existing
							? previous.filter((saved) => !sameSavedPackage(saved, candidate))
							: [...previous, candidate].slice(-MAX_SHORTLIST_ITEMS);
						if (!persistShortlist()) {
							savedPackages = previous;
							addMessage(copy.sita, copy.shortlistUnavailable);
							return;
						}
						const nowSaved = !existing;
						saveButton.setAttribute("aria-pressed", String(nowSaved));
						saveButton.textContent = nowSaved ? labels.remove : labels.save;
						renderShortlist();
						addMessage(
							copy.sita,
							nowSaved ? copy.shortlistSaved : copy.shortlistRemoved,
						);
					});
					cardContent.append(saveButton);
				}
				cardElement.append(cardContent);
				cardList.append(cardElement);
			}
			if (cards.length > MAX_VISIBLE_CARDS) {
				const showAll = document.createElement("button");
				showAll.type = "button";
				showAll.className = "sita-chat-card__show-all";
				showAll.dataset.sitaShowAllCards = "true";
				showAll.textContent = copy.showAllCards(cards.length);
				cardList.append(showAll);
			}
			bubble.append(cardList);
		}

		if (link) {
			const handoff = document.createElement("a");
			handoff.className = "sita-chat-handoff";
			handoff.href = link;
			handoff.target = "_blank";
			handoff.rel = "noopener noreferrer";
			handoff.textContent = copy.whatsapp;
			bubble.append(handoff);
		}

		if (source && isSafeCardUrl(source.href)) {
			const sourceLink = document.createElement("a");
			sourceLink.className = "sita-chat-source";
			sourceLink.href = source.href;
			sourceLink.textContent = source.label;
			if (/^https?:\/\//i.test(source.href)) {
				sourceLink.target = "_blank";
				sourceLink.rel = "noopener noreferrer";
			}
			bubble.append(sourceLink);

			if (source.updatedAt) {
				const updatedAt = new Date(source.updatedAt);
				if (!Number.isNaN(updatedAt.getTime())) {
					const freshness = document.createElement("span");
					freshness.className = "sita-chat-source-updated";
					const formattedDate = new Intl.DateTimeFormat(
						locale === "id" ? "id-ID" : "en-US",
						{ dateStyle: "medium", timeStyle: "short" },
					).format(updatedAt);
					freshness.textContent =
						locale === "id"
							? `Konten situs terakhir diperbarui ${formattedDate}`
							: `Site content last updated ${formattedDate}`;
					bubble.append(freshness);
				}
			}
		}

		if (!loading && sender === copy.sita) {
			const actions = document.createElement("div");
			actions.className = "sita-chat-message__actions";
			actions.setAttribute("role", "group");
			actions.setAttribute(
				"aria-label",
				locale === "id" ? "Aksi jawaban" : "Answer actions",
			);
			const helpful = document.createElement("button");
			helpful.type = "button";
			helpful.dataset.sitaFeedback = "true";
			helpful.setAttribute("aria-pressed", "false");
			helpful.setAttribute(
				"aria-label",
				locale === "id" ? "Jawaban membantu" : "Helpful answer",
			);
			helpful.textContent = "👍";
			const unhelpful = document.createElement("button");
			unhelpful.type = "button";
			unhelpful.dataset.sitaFeedback = "false";
			unhelpful.setAttribute("aria-pressed", "false");
			unhelpful.setAttribute(
				"aria-label",
				locale === "id" ? "Jawaban tidak membantu" : "Unhelpful answer",
			);
			unhelpful.textContent = "👎";
			const copyButton = document.createElement("button");
			copyButton.type = "button";
			copyButton.dataset.sitaCopy = "true";
			copyButton.setAttribute("aria-label", copy.copyAnswer);
			copyButton.textContent = copy.copyAnswer;
			actions.append(helpful, unhelpful, copyButton);
			bubble.append(actions);
		}

		if (!loading) {
			const stamp = document.createElement("time");
			stamp.className = "sita-chat-message__time";
			stamp.dateTime = new Date(timestamp).toISOString();
			stamp.textContent = new Intl.DateTimeFormat(
				locale === "id" ? "id-ID" : "en-US",
				{ hour: "2-digit", minute: "2-digit" },
			).format(timestamp);
			bubble.append(stamp);
		}

		if (!loading && persist) {
			const record: StoredChatMessage = {
				sender: sender === copy.you ? "you" : "sita",
				text,
				at: timestamp,
			};
			if (sender === copy.sita) {
				if (cards.length) record.cards = cards.slice(0, 6);
				if (suggestions.length) record.suggestions = suggestions.slice(0, 6);
				if (clarify) record.clarify = clarify;
				if (source) record.source = source;
				if (activeTopic) record.topic = activeTopic;
			}
			appendHistory(record);
		}

		chatMessages.append(bubble);
		if (suggestions.length) {
			const suggestionGroup = document.createElement("div");
			suggestionGroup.className = "sita-chat-suggestions";
			suggestionGroup.setAttribute("role", "group");
			suggestionGroup.setAttribute(
				"aria-label",
				locale === "id" ? "Saran pertanyaan" : "Suggested questions",
			);
			for (const suggestion of suggestions) {
				const button = document.createElement("button");
				button.type = "button";
				button.dataset.sitaSuggestion = suggestion.action || "ask";
				if (suggestion.topic) button.dataset.sitaTopic = suggestion.topic;
				button.textContent = suggestion.label;
				suggestionGroup.append(button);
			}
			chatMessages.append(suggestionGroup);
		}
		if (stickToBottom) {
			scrollChatToBottom();
		} else {
			setScrollNewVisible(true);
		}
		return bubble;
	}

	function clearUnread(): void {
		unreadCount = 0;
		if (badge) {
			badge.textContent = "";
			badge.classList.add("hidden");
		}
	}

	function setUnread(increment = 1): void {
		if (!chatPanel.classList.contains("hidden")) return;
		unreadCount = Math.max(1, unreadCount + increment);
		if (badge) {
			badge.textContent = String(unreadCount);
			badge.classList.remove("hidden");
		}
	}

	function setOpen(open: boolean) {
		chatPanel.classList.toggle("hidden", !open);
		chatWidget.classList.toggle("sita-chat--open", open);
		chatToggle.setAttribute("aria-expanded", String(open));
		if (open) {
			clearUnread();
			returnFocus =
				document.activeElement instanceof HTMLElement
					? document.activeElement
					: chatToggle;
			chatInput.focus();
			autoGrowInput();
			scrollToLatestAnswer();
			setScrollNewVisible(false);
		} else {
			returnFocus.focus();
		}
	}

	function hideLeadForm() {
		chatLeadForm.classList.add("hidden");
		chatLeadForm.reset();
		chatPanel.classList.remove("sita-chat-panel--lead-open");
	}

	function showDatePicker(): void {
		showDatePickerElement(dateForm, dateInput);
	}

	function hideDatePicker(): void {
		hideDatePickerElement(dateForm);
	}

	function resetSession() {
		for (const key of Object.keys(activeCriteria)) {
			delete activeCriteria[key as keyof ChatCriteria];
		}
		activeTopic = undefined;
		guideStep = null;
		setGuideSkipVisible(false);
		selectedQuestion = "";
		clearChatHistory();
		clearDraft();
		chatInput.value = "";
		autoGrowInput();
		setScrollNewVisible(false);
		try {
			sessionStorage.removeItem("sita-consultation-prefill");
		} catch {
			/* ignore unavailable storage */
		}
		hideDatePicker();
		for (const child of [...chatMessages.children]) {
			if (!(child instanceof HTMLElement)) continue;
			if (
				child.classList.contains("sita-chat-message--user") ||
				child.classList.contains("sita-chat-message--assistant") ||
				child.classList.contains("sita-chat-suggestions")
			) {
				child.remove();
			}
		}
		hideLeadForm();
		onboarding?.classList.remove("hidden");
		addMessage(copy.sita, copy.reset, [], undefined, [], false);
		chatInput.focus();
	}

	function startNewTopic() {
		for (const key of Object.keys(activeCriteria)) {
			delete activeCriteria[key as keyof ChatCriteria];
		}
		activeTopic = undefined;
		guideStep = null;
		setGuideSkipVisible(false);
		selectedQuestion = "";
		hideDatePicker();
		hideLeadForm();
		onboarding?.classList.remove("hidden");
		chatChoices.classList.remove("hidden");
		addMessage(copy.sita, copy.newTopic);
		chatInput.focus();
	}

	function showContactForm(label: string) {
		guideStep = null;
		setGuideSkipVisible(false);
		hideDatePicker();
		addMessage(copy.you, label);
		if (!selectedQuestion) selectedQuestion = label;
		addMessage(copy.sita, copy.contact);
		chatLeadForm.classList.remove("hidden");
		chatPanel.classList.add("sita-chat-panel--lead-open");
		chatLeadForm.querySelector<HTMLInputElement>("input[name='name']")?.focus();
	}

	async function askSita(
		question: string,
		topicHint?: string,
		echoQuestion = true,
	) {
		if (isSending) return;
		if (echoQuestion) {
			guideStep = null;
			setGuideSkipVisible(false);
			hideDatePicker();
		}
		isSending = true;
		const requestStartedAt = Date.now();
		const hintedTopic: ChatTopic | undefined =
			topicHint === "packages" ||
			topicHint === "venues" ||
			topicHint === "vendors"
				? topicHint
				: undefined;
		const explicitTopic = (await topicFromQuestion(question)) || hintedTopic;
		const isFollowUp = isContextualFollowUp(question);
		if (explicitTopic) activeTopic = explicitTopic;
		else if (!isFollowUp) activeTopic = undefined;
		const contextTopic =
			explicitTopic || (isFollowUp ? activeTopic : undefined);
		activeCriteria.budgetLimit =
			parseBudgetLimit(question) ?? activeCriteria.budgetLimit;
		activeCriteria.guestCount =
			parseGuestCount(question) ?? activeCriteria.guestCount;
		activeCriteria.city = parseCity(question) ?? activeCriteria.city;
		activeCriteria.eventDate =
			parseEventDate(question) ?? activeCriteria.eventDate;
		activeCriteria.vendorCategory =
			parseVendorCategory(question) ?? activeCriteria.vendorCategory;
		hideLeadForm();
		onboarding?.classList.add("hidden");
		selectedQuestion = question;
		if (echoQuestion) addMessage(copy.you, question);
		const loadingMessage = addMessage(
			copy.sita,
			copy.loading,
			[],
			undefined,
			[],
			true,
		);
		chatMessages.setAttribute("aria-busy", "true");
		const sendButton = chatComposer.querySelector<HTMLButtonElement>(
			"button[type='submit']",
		);
		if (sendButton) sendButton.disabled = true;
		chatInput.disabled = true;
		const choiceButtons = [
			...chatChoices.querySelectorAll<HTMLButtonElement>("button"),
		];
		for (const button of choiceButtons) button.disabled = true;

		try {
			const response = await fetch("/api/sita/chat", {
				method: "POST",
				headers: {
					"Content-Type": "application/json",
					Accept: "application/x-ndjson, application/json",
				},
				body: JSON.stringify({
					message: question,
					locale,
					...(contextTopic
						? {
								context: {
									topic: contextTopic,
									...(Object.keys(activeCriteria).length
										? { criteria: { ...activeCriteria } }
										: {}),
								},
							}
						: {}),
				}),
			});
			const contentType = response.headers.get("content-type") ?? "";
			let streamedResponse = false;
			let result: unknown;
			if (contentType.includes("application/x-ndjson") && response.body) {
				const reader = response.body.getReader();
				const decoder = new TextDecoder();
				let buffer = "";
				let streamBubble: HTMLElement | null = null;
				let donePayload: unknown;
				while (true) {
					const { value, done } = await reader.read();
					if (done) break;
					buffer += decoder.decode(value, { stream: true });
					const lines = buffer.split("\n");
					buffer = lines.pop() ?? "";
					for (const line of lines) {
						if (!line.trim()) continue;
						let parsedEvent: unknown;
						try {
							parsedEvent = JSON.parse(line);
						} catch {
							continue;
						}
						if (!parsedEvent || typeof parsedEvent !== "object") continue;
						const record = parsedEvent as Record<string, unknown>;
						if (record.type === "delta" && typeof record.text === "string") {
							if (!streamBubble) {
								loadingMessage.remove();
								streamBubble = addMessage(
									copy.sita,
									"",
									[],
									undefined,
									[],
									false,
									undefined,
									false,
								);
							}
							const textEl = streamBubble.querySelector<HTMLElement>(
								".sita-chat-message__text",
							);
							if (textEl) {
								textEl.textContent = `${textEl.textContent ?? ""}${record.text}`;
							}
						} else if (record.type === "done") {
							donePayload = record;
							streamedResponse = true;
						}
					}
				}
				streamBubble?.remove();
				loadingMessage.remove();
				result = donePayload;
			} else {
				result = await response.json();
			}
			if (response.status === 429) {
				const retryHeader =
					response.headers.get("Retry-After") ??
					response.headers.get("RateLimit-Reset") ??
					"60";
				const parsedRetry = Number(retryHeader);
				const seconds = Math.min(
					120,
					Math.max(
						1,
						Number.isFinite(parsedRetry) ? Math.ceil(parsedRetry) : 60,
					),
				);
				loadingMessage.remove();
				rateLimitedUntil = Date.now() + seconds * 1000;
				const bubble = addMessage(
					copy.sita,
					copy.rateLimited,
					[],
					undefined,
					[],
					false,
					undefined,
					false,
				);
				const note = document.createElement("span");
				note.className = "sita-chat-rate-note";
				bubble.append(note);
				let remaining = seconds;
				const renderNote = () => {
					note.textContent = copy.rateLimitedRetry(remaining);
				};
				renderNote();
				const timer = window.setInterval(() => {
					remaining -= 1;
					if (remaining <= 0) {
						window.clearInterval(timer);
						note.remove();
						rateLimitedUntil = 0;
						if (sendButton) sendButton.disabled = false;
						chatInput.disabled = false;
						for (const button of choiceButtons) button.disabled = false;
						return;
					}
					renderNote();
				}, 1000);
				return;
			}
			if (!response.ok) throw new Error("Sita request failed");
			const data =
				result && typeof result === "object"
					? (result as Partial<ChatResult>)
					: null;
			if (
				!data?.success ||
				typeof data.answer !== "string" ||
				!Array.isArray(data.cards) ||
				!data.cards.every(isChatCard) ||
				typeof data.offerContact !== "boolean" ||
				(data.unanswered !== undefined &&
					typeof data.unanswered !== "boolean") ||
				(data.confidence !== undefined &&
					typeof data.confidence !== "number") ||
				(data.suggestions !== undefined &&
					(!Array.isArray(data.suggestions) ||
						!data.suggestions.every(isChatSuggestion))) ||
				(data.clarify !== undefined && !isChatClarify(data.clarify)) ||
				(data.source !== undefined && !isChatSource(data.source)) ||
				(data.topic !== undefined && !isChatTopic(data.topic))
			) {
				throw new Error("Invalid Sita response");
			}

			const typingRemaining =
				minimumTypingDuration - (Date.now() - requestStartedAt);
			if (typingRemaining > 0) {
				await new Promise<void>((resolve) => {
					window.setTimeout(resolve, typingRemaining);
				});
			}

			loadingMessage.remove();
			const lowConfidence =
				typeof data.confidence === "number" && data.confidence < 0.6;
			if (data.unanswered || lowConfidence) {
				window.dispatchEvent(
					new CustomEvent("sita:no-match", {
						detail: {
							topic: data.topic ?? contextTopic,
							locale,
							queryHash: hashSitaQuestion(question),
							sample: sanitizeSitaQuerySample(question),
							fallback: Boolean(data.unanswered),
						},
					}),
				);
			}
			const suggestions = (data.suggestions || []).filter(
				(suggestion) =>
					!visibleChoiceLabels.has(suggestion.label.trim().toLocaleLowerCase()),
			);
			if (
				lowConfidence &&
				!suggestions.some((suggestion) => suggestion.action === "contact")
			) {
				suggestions.push({
					label: copy.confirmWithAdmin,
					action: "contact",
				});
			}
			if (data.topic) activeTopic = data.topic;
			addFollowUpSuggestions(suggestions);
			const answerBubble = addMessage(
				copy.sita,
				lowConfidence && !data.unanswered
					? `${data.answer}\n\n${copy.lowConfidence}`
					: data.answer,
				data.cards,
				undefined,
				suggestions,
				false,
				data.clarify,
				true,
				data.source,
				!streamedResponse,
			);
			if (!chatPanel.classList.contains("hidden")) {
				scrollMessageToTop(answerBubble);
			}
			if (data.clarify?.options.some((option) => parseEventDate(option))) {
				showDatePicker();
			}
			if (chatPanel.classList.contains("hidden")) {
				setUnread();
			}
			window.dispatchEvent(
				new CustomEvent("sita:answer", {
					detail: {
						topic: data.topic ?? contextTopic,
						locale,
						confidence: data.confidence ?? 0,
						fallback: Boolean(data.unanswered),
						clarify: Boolean(data.clarify),
						responseMs: Date.now() - requestStartedAt,
						queryHash: hashSitaQuestion(question),
						turnId: answerBubble.dataset.sitaTurnId,
					},
				}),
			);
		} catch {
			loadingMessage.remove();
			hideLeadForm();
			chatChoices.classList.remove("hidden");
			lastFailedQuestion = question;
			const errorBubble = addMessage(copy.sita, copy.unavailable);
			const retryButton = document.createElement("button");
			retryButton.type = "button";
			retryButton.className = "sita-chat-retry";
			retryButton.dataset.sitaRetry = "true";
			retryButton.textContent = copy.retry;
			errorBubble.append(retryButton);
		} finally {
			chatMessages.setAttribute("aria-busy", "false");
			const stillRateLimited = rateLimitedUntil > Date.now();
			if (sendButton && !stillRateLimited) sendButton.disabled = false;
			if (!stillRateLimited) chatInput.disabled = false;
			for (const button of choiceButtons) button.disabled = stillRateLimited;
			isSending = false;
		}
	}

	chatToggle.addEventListener("click", () => {
		setOpen(chatPanel.classList.contains("hidden"));
	});
	chatCloseButton.addEventListener("click", () => setOpen(false));
	resetButton?.addEventListener("click", resetSession);
	document.addEventListener("keydown", (event) => {
		if (event.key !== "Escape") return;
		if (compareView && !compareView.classList.contains("hidden")) {
			setCompareOpen(false);
			return;
		}
		if (shortlistPanel && !shortlistPanel.classList.contains("hidden")) {
			setShortlistOpen(false);
			return;
		}
		if (!chatPanel.classList.contains("hidden")) {
			setOpen(false);
		}
	});

	onboarding?.addEventListener("click", (event) => {
		const target = event.target;
		if (!(target instanceof Element)) return;
		if (target.closest("[data-sita-guide]")) {
			startGuide();
			return;
		}
		const example = target.closest<HTMLButtonElement>("[data-sita-example]");
		if (!example) return;
		const exampleQuestion =
			example.dataset.sitaExample || example.textContent?.trim() || "";
		if (isBookingIntent(exampleQuestion)) {
			startGuide();
			return;
		}
		void askSita(exampleQuestion);
	});

	shortlistToggle?.addEventListener("click", () => {
		const isHidden = shortlistPanel?.classList.contains("hidden") ?? true;
		setShortlistOpen(isHidden);
	});

	guideSkipButton?.addEventListener("click", () => {
		skipGuideStep();
	});

	shortlistPanel?.addEventListener("click", (event) => {
		const target = event.target;
		if (!(target instanceof Element)) return;
		if (target.closest("[data-sita-shortlist-close]")) {
			setShortlistOpen(false);
			return;
		}
		if (target.closest("[data-sita-shortlist-compare]")) {
			compareShortlist();
			return;
		}
		if (target.closest("[data-sita-shortlist-contact]")) {
			shareShortlistToAdmin();
			return;
		}
		if (target.closest("[data-sita-shortlist-export]")) {
			exportShortlist();
			return;
		}
		if (target.closest("[data-sita-shortlist-clear]")) {
			const previous = savedPackages;
			savedPackages = [];
			if (!persistShortlist()) {
				savedPackages = previous;
				addMessage(copy.sita, copy.shortlistUnavailable);
				return;
			}
			shortlistUndo = previous;
			renderShortlist();
			showShortlistUndo(copy.shortlistCleared);
			return;
		}
		if (target.closest("[data-sita-shortlist-undo]")) {
			undoShortlistChange();
			return;
		}
		const remove = target.closest<HTMLButtonElement>(
			"[data-sita-shortlist-remove]",
		);
		if (!remove) return;
		const href = remove.dataset.sitaShortlistRemove ?? "";
		const title = remove.dataset.sitaShortlistTitle ?? "";
		const previous = savedPackages;
		savedPackages = previous.filter(
			(item) => !(item.href === href && item.title === title),
		);
		if (!persistShortlist()) {
			savedPackages = previous;
			return;
		}
		shortlistUndo = previous;
		renderShortlist();
		showShortlistUndo(copy.shortlistRemoved);
	});

	compareView?.addEventListener("click", (event) => {
		const target = event.target;
		if (!(target instanceof Element)) return;
		if (target.closest("[data-sita-shortlist-compare-close]")) {
			setCompareOpen(false);
			return;
		}
		if (target.closest("[data-sita-shortlist-compare-ask]")) {
			askSitaToCompareShortlist();
		}
	});

	chatChoices.addEventListener("click", (event) => {
		const target = event.target;
		if (!(target instanceof Element)) return;
		const shareButton = target.closest<HTMLButtonElement>(
			"[data-sita-share-shortlist]",
		);
		if (shareButton) {
			shareShortlistToAdmin();
			return;
		}
		if (target.closest("[data-sita-new-topic]")) {
			startNewTopic();
			return;
		}
		const choice = target.closest<HTMLButtonElement>("[data-sita-topic]");
		if (!choice) return;
		const label = choice.textContent?.trim() || "";
		if (choice.dataset.sitaTopic === "contact") {
			showContactForm(label);
			return;
		}
		if (choice.dataset.sitaTopic === "booking") {
			startGuide();
			return;
		}
		void askSita(label, choice.dataset.sitaTopic);
	});

	chatMessages.addEventListener("click", async (event) => {
		const target = event.target;
		if (!(target instanceof Element)) return;
		const retryButton = target.closest<HTMLButtonElement>("[data-sita-retry]");
		if (retryButton) {
			if (lastFailedQuestion) void askSita(lastFailedQuestion);
			return;
		}
		const showAllCards = target.closest<HTMLButtonElement>(
			"[data-sita-show-all-cards]",
		);
		if (showAllCards) {
			const cardList = showAllCards.closest<HTMLElement>(".sita-chat-cards");
			for (const card of cardList?.querySelectorAll<HTMLElement>(
				".sita-chat-card--hidden",
			) ?? []) {
				card.classList.remove("sita-chat-card--hidden");
			}
			showAllCards.remove();
			return;
		}
		const feedbackButton = target.closest<HTMLButtonElement>(
			"[data-sita-feedback]",
		);
		if (feedbackButton) {
			const group = feedbackButton.parentElement;
			if (
				feedbackButton.disabled ||
				group?.dataset.sitaFeedbackVoted === "true"
			) {
				return;
			}
			if (group) group.dataset.sitaFeedbackVoted = "true";
			for (const button of group?.querySelectorAll<HTMLButtonElement>(
				"[data-sita-feedback]",
			) ?? []) {
				button.setAttribute("aria-pressed", String(button === feedbackButton));
				button.disabled = true;
			}
			const bubble = feedbackButton.closest<HTMLElement>(".sita-chat-message");
			window.dispatchEvent(
				new CustomEvent("sita:feedback", {
					detail: {
						helpful: feedbackButton.dataset.sitaFeedback === "true",
						turnId: bubble?.dataset.sitaTurnId,
						topic: bubble?.dataset.sitaTopic,
						locale,
					},
				}),
			);
			return;
		}
		const copyButton = target.closest<HTMLButtonElement>("[data-sita-copy]");
		if (copyButton) {
			const bubble = copyButton.closest<HTMLElement>(".sita-chat-message");
			const textEl = bubble?.querySelector<HTMLElement>(
				".sita-chat-message__text",
			);
			const text = textEl?.textContent ?? "";
			if (text) {
				try {
					await navigator.clipboard.writeText(text);
					copyButton.textContent = copy.copied;
					copyButton.disabled = true;
					setTimeout(() => {
						copyButton.textContent = copy.copyAnswer;
						copyButton.disabled = false;
					}, 1500);
				} catch {
					/* clipboard unavailable */
				}
			}
			return;
		}
		const clarifyButton = target.closest<HTMLButtonElement>(
			"[data-sita-clarify]",
		);
		if (clarifyButton) {
			const option = clarifyButton.dataset.sitaClarify || "";
			if (!option) return;
			if (/^(hubungi admin|contact the team)$/i.test(option)) {
				showContactForm(option);
				return;
			}
			void askSita(option);
			return;
		}
		const suggestion = target.closest<HTMLButtonElement>(
			"[data-sita-suggestion]",
		);
		if (!suggestion) return;
		const label = suggestion.textContent?.trim() || "";
		if (suggestion.dataset.sitaSuggestion === "contact") {
			showContactForm(label);
			return;
		}
		void askSita(label, suggestion.dataset.sitaTopic);
	});

	chatComposer.addEventListener("submit", (event) => {
		event.preventDefault();
		if (isSending) return;
		const question = chatInput.value.trim();
		if (!question) {
			addMessage(copy.sita, copy.empty);
			chatInput.focus();
			return;
		}
		chatInput.value = "";
		clearDraft();
		autoGrowInput();
		if (guideStep) {
			addMessage(copy.you, question);
			handleGuideAnswer(question);
			return;
		}
		if (isBookingIntent(question)) {
			startGuide();
			return;
		}
		void askSita(question);
	});

	chatInput.addEventListener("input", () => {
		autoGrowInput();
		saveDraft();
	});

	chatInput.addEventListener("keydown", (event) => {
		const keyEvent = event as KeyboardEvent;
		if (keyEvent.key !== "Enter" || keyEvent.shiftKey || keyEvent.isComposing) {
			return;
		}
		event.preventDefault();
		if (isSending) return;
		if (typeof chatComposer.requestSubmit === "function") {
			chatComposer.requestSubmit();
		} else {
			chatComposer.dispatchEvent(
				new Event("submit", { bubbles: true, cancelable: true }),
			);
		}
	});

	chatScrollNew?.addEventListener("click", () => {
		scrollChatToBottom();
		chatInput.focus();
	});

	chatMessages.addEventListener("scroll", () => {
		if (isNearBottom()) setScrollNewVisible(false);
	});

	chatPanel.addEventListener("keydown", (event) => {
		if (event.key !== "Tab") return;
		const focusables = [
			...chatPanel.querySelectorAll<HTMLElement>(
				'a[href], button:not([disabled]), input:not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])',
			),
		].filter(
			(element) =>
				!element.closest(".hidden") && !element.hasAttribute("hidden"),
		);
		if (!focusables.length) return;
		const first = focusables[0];
		const last = focusables[focusables.length - 1];
		if (event.shiftKey && document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	});

	if (
		dateForm instanceof HTMLFormElement &&
		dateInput instanceof HTMLInputElement
	) {
		dateForm.addEventListener("submit", (event) => {
			event.preventDefault();
			const value = dateInput.value.trim();
			const iso = parseEventDate(value);
			if (!iso || isPastEventDate(iso)) {
				addMessage(copy.sita, copy.invalidDate);
				return;
			}
			hideDatePicker();
			if (guideStep === "date") {
				addMessage(copy.you, formatEventDateInput(iso));
				handleGuideAnswer(iso);
				return;
			}
			void askSita(
				locale === "id" ? `Tersedia tanggal ${iso}?` : `Is ${iso} available?`,
			);
		});
	}

	async function submitSitaLead(
		name: string,
		phone: string,
		message: string,
		website: string,
	): Promise<boolean> {
		try {
			const response = await fetch("/api/sita/leads", {
				method: "POST",
				headers: { "Content-Type": "application/json" },
				body: JSON.stringify({
					name,
					phone,
					topic: activeTopic ?? "other",
					...(Object.keys(activeCriteria).length
						? { criteria: { ...activeCriteria } }
						: {}),
					score: leadScore(),
					message: message.slice(0, 1000),
					website,
				}),
			});
			return response.ok;
		} catch {
			return false;
		}
	}

	chatLeadForm.addEventListener("submit", async (event) => {
		event.preventDefault();
		const formData = new FormData(chatLeadForm);
		const name = String(formData.get("name") || "").trim();
		const phone = normalizeIndonesianPhone(String(formData.get("phone") || ""));
		const consent = formData.get("consent") === "on";
		const website = String(formData.get("website") || "").trim();
		const whatsappLink = chatWidget.dataset.whatsappLink;

		if (!name || !consent) {
			addMessage(copy.sita, copy.invalidContact);
			return;
		}
		if (!phone) {
			addMessage(copy.sita, copy.invalidPhone);
			return;
		}
		if (!whatsappLink) {
			addMessage(copy.sita, copy.invalidLink);
			return;
		}

		const baseMessage =
			locale === "id"
				? `Halo admin Sagita, nama saya ${name}. Saya ingin bertanya: ${selectedQuestion}. Nomor WhatsApp saya ${phone}.`
				: `Hello Sagita team, my name is ${name}. I have a question: ${selectedQuestion}. My WhatsApp number is ${phone}.`;
		const summary = criteriaSummary();
		const message = summary.length
			? `${baseMessage}\n${summary.join("\n")}`
			: baseMessage;

		const leadSaved = await submitSitaLead(name, phone, message, website);

		try {
			const destination = new URL(whatsappLink);
			if (!["http:", "https:"].includes(destination.protocol)) {
				throw new Error("Invalid WhatsApp link protocol");
			}
			destination.searchParams.set("text", message);
			addMessage(
				copy.sita,
				leadSaved ? copy.handoff : copy.handoffUnsaved,
				[],
				destination.toString(),
			);
			hideLeadForm();
		} catch {
			addMessage(copy.sita, copy.invalidLink);
		}
	});

	chatLeadForm
		.querySelector<HTMLButtonElement>("[data-sita-skip]")
		?.addEventListener("click", () => {
			hideLeadForm();
			addMessage(copy.sita, copy.skipped);
			chatInput.focus();
		});

	function renderHistoryFromStorage(): void {
		for (const child of [...chatMessages.children]) {
			if (!(child instanceof HTMLElement)) continue;
			if (
				child.classList.contains("sita-chat-message--user") ||
				child.classList.contains("sita-chat-message--assistant") ||
				child.classList.contains("sita-chat-suggestions")
			) {
				child.remove();
			}
		}
		for (const item of readHistory()) {
			if (item.topic) activeTopic = item.topic;
			addMessage(
				item.sender === "you" ? copy.you : copy.sita,
				item.text,
				item.cards ?? [],
				undefined,
				item.suggestions ?? [],
				false,
				item.clarify,
				false,
				item.source,
				false,
				item.at,
			);
		}
		scrollChatToBottom();
	}

	renderHistoryFromStorage();
	restoreDraft();
	autoGrowInput();

	try {
		const deepLinkQuestion = new URL(window.location.href).searchParams
			.get("q")
			?.trim();
		if (deepLinkQuestion) {
			setOpen(true);
			void askSita(deepLinkQuestion.slice(0, 500));
		}
	} catch {
		/* ignore unavailable location */
	}

	window.addEventListener("storage", (event) => {
		if (event.key !== CHAT_HISTORY_KEY) return;
		renderHistoryFromStorage();
		if (chatPanel.classList.contains("hidden")) setUnread();
	});
})();
