import type { Locale } from "../config/locales.js";

type FaqCopy = {
	kategori: string;
	question: string;
	answer: string;
};

const faqCopyByUuid: Record<string, Record<Locale, FaqCopy>> = {
	"4b9411a3-ccc5-44fd-bc24-e8dc7065773c": {
		en: {
			kategori: "Wedding Planning",
			question: "When should we start planning our wedding?",
			answer:
				"We recommend beginning 6–12 months before your wedding day. This gives you time to choose a date, venue, and concept, set a budget, and secure your preferred vendors at a comfortable pace.",
		},
		id: {
			kategori: "Perencanaan Pernikahan",
			question: "Kapan sebaiknya kami mulai merencanakan pernikahan?",
			answer:
				"Kami menyarankan Anda mulai merencanakan pernikahan 6–12 bulan sebelumnya. Dengan waktu yang cukup, Anda dapat menentukan tanggal, lokasi, konsep, dan anggaran, sekaligus memilih vendor tanpa terburu-buru.",
		},
	},
	"fa2b17f9-f0d4-4849-8373-8d787b80113e": {
		en: {
			kategori: "Packages & Services",
			question: "What is included in a wedding planning package?",
			answer:
				"Package inclusions vary. During a consultation, our team can walk you through the scope, terms, and pricing of each available option so you can decide what fits your plans.",
		},
		id: {
			kategori: "Paket & Layanan",
			question: "Apa saja yang termasuk dalam paket wedding planner?",
			answer:
				"Cakupan setiap paket dapat berbeda. Dalam konsultasi, tim kami dapat menjelaskan layanan, ketentuan, dan harga pada pilihan yang tersedia agar Anda dapat mempertimbangkan paket yang sesuai dengan rencana.",
		},
	},
	"9f25d34e-2a60-42cf-8379-ed069dc50ac0": {
		en: {
			kategori: "Booking & Payments",
			question: "How do we book a package and arrange payment?",
			answer:
				"Once we’ve discussed your plans and agreed on a package, our team will confirm availability and send the booking details and invoice. Payments can be made by bank transfer according to the schedule outlined in your service agreement.",
		},
		id: {
			kategori: "Pemesanan & Pembayaran",
			question: "Bagaimana cara memesan paket dan melakukan pembayaran?",
			answer:
				"Setelah membahas kebutuhan dan menyepakati paket, tim kami akan mengonfirmasi ketersediaan tanggal serta mengirimkan rincian pemesanan dan tagihan. Pembayaran dapat dilakukan melalui transfer bank sesuai tahapan dalam kesepakatan layanan.",
		},
	},
	"6bb623f8-916a-436b-85b3-a57035fe5ac5": {
		en: {
			kategori: "Vendors & Partners",
			question: "Can we work with vendors of our choice?",
			answer:
				"Share your vendor preferences during a consultation. Our team can discuss how they fit into your plans and clarify the scope included in the package you choose.",
		},
		id: {
			kategori: "Vendor & Mitra",
			question: "Apakah kami boleh menggunakan vendor pilihan sendiri?",
			answer:
				"Silakan sampaikan pilihan vendor Anda saat konsultasi. Tim kami dapat membahas kesesuaiannya dengan rencana serta menjelaskan cakupan yang termasuk dalam paket pilihan Anda.",
		},
	},
	"fd90f57c-53aa-4b5d-8e11-faea4808686d": {
		en: {
			kategori: "Wedding-Day Coordination",
			question: "What will your team handle on the wedding day?",
			answer:
				"The team’s role on the day depends on the package and agreed scope. We’ll explain the responsibilities and schedule during your consultation.",
		},
		id: {
			kategori: "Koordinasi Hari Pernikahan",
			question: "Apa peran tim perencana pernikahan pada hari acara?",
			answer:
				"Peran tim pada hari acara mengikuti paket dan cakupan yang disepakati. Rincian tugas serta susunan waktunya akan dibahas saat konsultasi.",
		},
	},
	"95b200f1-69c7-4f1b-a76b-172bcf5fcc55": {
		en: {
			kategori: "Changes & Cancellations",
			question: "Can we change our wedding date or package after booking?",
			answer:
				"Please let us know as soon as possible if you need to make a change. Requests made at least 30 days before the event can be considered, subject to availability. Cancellations are handled according to the terms in your service agreement.",
		},
		id: {
			kategori: "Perubahan & Pembatalan",
			question: "Apakah tanggal atau paket dapat diubah setelah pemesanan?",
			answer:
				"Jika perlu melakukan perubahan, silakan hubungi tim kami sesegera mungkin. Permintaan yang diajukan setidaknya 30 hari sebelum acara dapat dipertimbangkan sesuai ketersediaan. Pembatalan mengikuti ketentuan dalam kesepakatan layanan.",
		},
	},
	"a7c3f5e1-4b2d-4c68-9a1f-0d5e7b9c2a44": {
		en: {
			kategori: "Wedding Planning",
			question: "Can we start before our wedding date is final?",
			answer:
				"Yes. You can start with your preferred venue, budget range, and the overall feel of the day. We will help refine the timeline and details once the date is confirmed.",
		},
		id: {
			kategori: "Perencanaan Pernikahan",
			question: "Boleh mulai merencanakan sebelum tanggal pernikahan pasti?",
			answer:
				"Boleh. Anda bisa mulai dari venue incaran, rentang anggaran, dan gambaran suasana acara. Tim kami akan membantu menyusun linimasa dan detailnya setelah tanggal dipastikan.",
		},
	},
	"b6e8d0a2-7c13-4f59-8d24-1a9c3e5f7b60": {
		en: {
			kategori: "Changes & Cancellations",
			question: "How can we reach the team if we have other questions?",
			answer:
				"You can chat with us on WhatsApp or use the consultation form. Share your plans and questions, and our team will help you decide on the next steps.",
		},
		id: {
			kategori: "Perubahan & Pembatalan",
			question: "Bagaimana cara menghubungi tim jika ada pertanyaan lain?",
			answer:
				"Anda bisa menghubungi kami melalui WhatsApp atau mengisi formulir konsultasi. Ceritakan rencana dan pertanyaan Anda, tim kami akan membantu langkah berikutnya.",
		},
	},
};

const categoryNames: Record<string, Record<Locale, string>> = {
	"Perencanaan Pernikahan": {
		en: "Wedding Planning",
		id: "Perencanaan Pernikahan",
	},
	"Paket & Layanan": { en: "Packages & Services", id: "Paket & Layanan" },
	"Pemesanan & Pembayaran": {
		en: "Booking & Payments",
		id: "Pemesanan & Pembayaran",
	},
	"Vendor & Mitra": { en: "Vendors & Partners", id: "Vendor & Mitra" },
	"Pelaksanaan Acara": {
		en: "Wedding-Day Coordination",
		id: "Koordinasi Hari Pernikahan",
	},
	"Perubahan & Pembatalan": {
		en: "Changes & Cancellations",
		id: "Perubahan & Pembatalan",
	},
};

function asText(value: unknown): string {
	return String(value ?? "").trim();
}

function localizeField(
	value: unknown,
	seed: Record<Locale, FaqCopy> | undefined,
	field: keyof FaqCopy,
	locale: Locale,
): string {
	const text = asText(value);
	if (!seed) return text;

	return seed.id[field] === text || seed.en[field] === text
		? seed[locale][field]
		: text;
}

function faqEntriesForLocale(value: unknown, locale: Locale): unknown[] {
	if (!Array.isArray(value)) return [];
	return value.filter((item) => {
		if (!item || typeof item !== "object") return true;
		const faq = item as Record<string, unknown>;
		const faqLocale = asText(faq.locale);
		if (!faqLocale || faqLocale === locale) return true;
		return locale === "id" && Boolean(faqCopyByUuid[asText(faq.uuid)]);
	});
}

function localizeCategory(value: unknown, locale: Locale): string {
	const text = asText(value);
	return locale === "en" ? (categoryNames[text]?.en ?? text) : text;
}

export function localizeFaqs(value: unknown, locale: Locale): unknown[] {
	return faqEntriesForLocale(value, locale).map((item) => {
		if (!item || typeof item !== "object") return item;
		const faq = item as Record<string, unknown>;
		const uuid = asText(faq.uuid);
		const seed = faqCopyByUuid[uuid];

		return {
			...faq,
			kategori: localizeCategory(faq.kategori, locale),
			question: localizeField(faq.question, seed, "question", locale),
			answer: localizeField(faq.answer, seed, "answer", locale),
		};
	});
}

export function localizeFaqCategories(
	value: unknown,
	locale: Locale,
): unknown[] {
	if (!Array.isArray(value)) return [];
	return value.map((category) =>
		typeof category === "string"
			? (categoryNames[category]?.[locale] ?? category)
			: category,
	);
}

type HomeFaqItem = { id: string; question: string; answer: string };
export type HomeFaqGroup = {
	id: string;
	kategori: string;
	items: HomeFaqItem[];
};

const homeFaqGroupCopy: Record<string, Record<Locale, string>> = {
	start: { en: "Getting started", id: "Memulai" },
	packages: { en: "Packages & payment", id: "Paket & pembayaran" },
	vendors: { en: "Vendors & coordination", id: "Vendor & koordinasi" },
	support: { en: "Changes & support", id: "Perubahan & bantuan" },
};

const categoryToHomeGroup: Record<string, string> = {
	"Perencanaan Pernikahan": "start",
	"Paket & Layanan": "packages",
	"Pemesanan & Pembayaran": "packages",
	"Vendor & Mitra": "vendors",
	"Pelaksanaan Acara": "vendors",
	"Perubahan & Pembatalan": "support",
};

const homeGroupOrder = ["start", "packages", "vendors", "support"];

function homeGroupId(category: string): string {
	if (categoryToHomeGroup[category]) return categoryToHomeGroup[category];
	return (
		category
			.toLowerCase()
			.replace(/[^a-z0-9]+/g, "-")
			.replace(/^-|-$/g, "") || "faq"
	);
}

export function getHomeFaqs(value: unknown, locale: Locale): HomeFaqGroup[] {
	const entries = faqEntriesForLocale(value, locale);
	const localized = localizeFaqs(entries, locale);

	const groups = new Map<string, HomeFaqGroup>();

	entries.forEach((item, index) => {
		if (!item || typeof item !== "object") return;
		const faq = item as Record<string, unknown>;
		const localizedFaq = (localized[index] ?? {}) as Record<string, unknown>;
		const category = asText(faq.kategori);
		const id = homeGroupId(category);

		if (!groups.has(id)) {
			groups.set(id, {
				id,
				kategori:
					homeFaqGroupCopy[id]?.[locale] ||
					asText(localizedFaq.kategori) ||
					category,
				items: [],
			});
		}

		groups.get(id)?.items.push({
			id: asText(faq.uuid) || String(index),
			question: asText(localizedFaq.question),
			answer: asText(localizedFaq.answer),
		});
	});

	const ordered = homeGroupOrder
		.filter((id) => groups.has(id))
		.map((id) => groups.get(id))
		.filter((group): group is HomeFaqGroup => Boolean(group));

	const extras = [...groups.entries()]
		.filter(([id]) => !homeGroupOrder.includes(id))
		.map(([, group]) => group);

	return [...ordered, ...extras];
}
