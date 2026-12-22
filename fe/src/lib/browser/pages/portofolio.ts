import { initInfiniteCarousel } from "../infiniteCarousel.js";

const reduceMotion = window.matchMedia(
	"(prefers-reduced-motion: reduce)",
).matches;
const rootArtha = document.documentElement;
rootArtha.classList.add("sw-lp-js");
if (reduceMotion) rootArtha.classList.add("sw-lp-tanpa-scrub");
let siap = false;
window.setTimeout(() => {
	if (!siap) rootArtha.classList.remove("sw-lp-js");
}, 12000);

document
	.querySelectorAll<HTMLImageElement | HTMLVideoElement>("[data-src]")
	.forEach((el) => {
		if (el instanceof HTMLVideoElement && "srcHp" in el.dataset) return;
		const src = el.dataset.src;
		if (src) el.src = src;
		const srcset = el.dataset.srcset;
		if (srcset && el instanceof HTMLImageElement) el.srcset = srcset;
	});

const portfolioPhotosData = document.getElementById("portfolioPhotosData");
const portfolioMarquee = document.querySelector<HTMLElement>(
	".sw-marquee--porto .sw-marquee__jalur",
);
const monitor = document.querySelector<HTMLElement>(".sw-monitor");
const monitorVideo = monitor?.querySelector<HTMLIFrameElement>("iframe");
const monitorCaption = monitor?.querySelector<HTMLElement>("figcaption.sw-cap");
const isEnglish = document.documentElement.lang === "en";
if (monitorVideo) {
	monitorVideo.title = isEnglish
		? "Wedding celebration from the Sagita portfolio"
		: "Momen pernikahan dalam portofolio Sagita";
}
if (monitorCaption) {
	monitorCaption.textContent = isEnglish
		? "A wedding celebration from the Sagita Wedding portfolio."
		: "Momen perayaan pernikahan dari portofolio Sagita Wedding.";
}
if (portfolioPhotosData && portfolioMarquee) {
	try {
		const parsed: unknown = JSON.parse(
			portfolioPhotosData.dataset.photos ?? "[]",
		);
		if (!Array.isArray(parsed)) {
			throw new TypeError("Portfolio photos data must be an array.");
		}
		const photos = parsed.filter(
			(photo): photo is { name: string; albumName: string; image: string } =>
				typeof photo === "object" &&
				photo !== null &&
				"name" in photo &&
				typeof photo.name === "string" &&
				"albumName" in photo &&
				typeof photo.albumName === "string" &&
				"image" in photo &&
				typeof photo.image === "string" &&
				/^(https?:\/\/|\/(?!\/))/i.test(photo.image),
		);
		if (photos.length > 0) {
			const cards = [...photos, ...photos].map((photo, index) => {
				const duplicate = index >= photos.length;
				const card = document.createElement("div");
				card.className = "sw-porto";
				if (duplicate) {
					card.setAttribute("aria-hidden", "true");
				}

				const figure = document.createElement("figure");
				const imageWrapper = document.createElement("div");
				imageWrapper.className = "sw-porto__gbr";
				const image = document.createElement("img");
				image.src = photo.image;
				image.alt = "";
				image.loading = "lazy";
				image.decoding = "async";
				image.width = 360;
				image.height = 480;
				imageWrapper.append(image);

				const caption = document.createElement("figcaption");
				caption.textContent = photo.name || photo.albumName;
				figure.append(imageWrapper, caption);
				card.append(figure);
				return card;
			});
			portfolioMarquee.replaceChildren(...cards);
		}
	} catch (error) {
		console.error("Portfolio photos could not be loaded.", error);
	}
}

const fokusTerlihat = (target: EventTarget | null) => {
	try {
		return target instanceof Element && target.matches(":focus-visible");
	} catch {
		return false;
	}
};

const muncul = [...document.querySelectorAll<HTMLElement>("[data-muncul]")];
const tanpaViewTimeline = !window.CSS?.supports?.("animation-timeline: view()");
if (
	muncul.length &&
	tanpaViewTimeline &&
	!reduceMotion &&
	"IntersectionObserver" in window
) {
	const pengamat = new IntersectionObserver(
		(entries) => {
			entries.forEach((entry) => {
				if (entry.isIntersecting) {
					entry.target.classList.add("sw-masuk");
					pengamat.unobserve(entry.target);
				}
			});
		},
		{ rootMargin: "0px 0px -10% 0px", threshold: 0.05 },
	);
	muncul.forEach((el) => {
		pengamat.observe(el);
	});
} else if (tanpaViewTimeline) {
	muncul.forEach((el) => {
		el.classList.add("sw-masuk");
	});
}

const panggung = document.querySelector<HTMLElement>(".sw-hero__panggung");
const produk = [...document.querySelectorAll<HTMLElement>(".sw-produk__item")];
const lapis = [...document.querySelectorAll<HTMLElement>(".sw-hero__lapis")];
if (panggung && produk.length && produk.length === lapis.length) {
	const koneksi = (
		navigator as Navigator & {
			connection?: { saveData?: boolean; effectiveType?: string };
		}
	).connection;
	const hemat =
		Boolean(koneksi?.saveData) || /2g|3g/.test(koneksi?.effectiveType || "");
	const satuVideo = window.matchMedia("(max-width: 899px)").matches;
	const bolehVideo = !reduceMotion && !hemat;
	let siapIdle = false;
	let izinVideo = false;
	const jalankanSaatIdle = (fn: () => void) => {
		const idleWindow = window as Window & {
			requestIdleCallback?: (
				cb: () => void,
				opts?: { timeout: number },
			) => number;
		};
		if (typeof idleWindow.requestIdleCallback === "function") {
			idleWindow.requestIdleCallback(fn, { timeout: 3000 });
		} else {
			window.setTimeout(fn, 2500);
		}
	};
	const videoKe = (i: number) => {
		const video = lapis[i].querySelector<HTMLVideoElement>("video");
		if (!video || !bolehVideo || !izinVideo) return null;
		if (!video.getAttribute("src")) {
			video.muted = true;
			video.preload = "none";
			video.loop = satuVideo;
			const sumber = `/img/portofolio/landing/hero/video-${i + 1}.mp4`;
			if (sumber) video.setAttribute("src", sumber);
		}
		return video;
	};
	const gambarKe = (i: number) => {
		const gambar = lapis[i].querySelector<HTMLImageElement>("img");
		if (!gambar || gambar.getAttribute("src")) return;
		if (gambar.dataset.srcset) {
			gambar.setAttribute("srcset", gambar.dataset.srcset);
		}
		if (gambar.dataset.src) gambar.setAttribute("src", gambar.dataset.src);
	};
	const videoSiap: boolean[] = [];
	let aktif = 0;
	let berjalan = false;
	let terlihat = true;
	let bingkai = 0;
	let terakhir = performance.now();
	let jeda = 0;
	const aktifkanVideo = () => {
		if (!siapIdle || !terlihat || document.hidden || izinVideo) return;
		izinVideo = true;
		gambarKe(aktif);
		videoKe(aktif);
		terakhir = performance.now();
		mulai();
	};
	const mulai = () => {
		if (!berjalan || !terlihat || document.hidden) return;
		const video = videoKe(aktif);
		if (video && !videoSiap[aktif]) {
			const diputar = video.play();
			if (diputar?.catch) {
				void diputar.catch(() => {
					videoSiap[aktif] = true;
					terakhir = performance.now();
				});
			}
		}
		if (!bingkai) {
			terakhir = performance.now() - jeda;
			bingkai = requestAnimationFrame(detak);
		}
	};
	const ganti = (indeks: number) => {
		const berikut = (indeks + produk.length) % produk.length;
		const lama = lapis[aktif].querySelector<HTMLVideoElement>("video");
		if (lama?.getAttribute("src")) lama.pause();
		if (bingkai) cancelAnimationFrame(bingkai);
		bingkai = 0;
		aktif = berikut;
		produk.forEach((el, i) => {
			el.classList.toggle("sw-aktif", i === berikut);
			el.style.setProperty("--isi", "0");
		});
		lapis.forEach((el, i) => {
			el.classList.toggle("sw-aktif", i === berikut);
			el.querySelector("video")?.classList.remove("sw-main");
		});
		gambarKe(berikut);
		const video = videoKe(berikut);
		if (video?.getAttribute("src")) {
			try {
				video.currentTime = 0;
			} catch {}
		}
		terakhir = performance.now();
		jeda = 0;
		mulai();
	};
	const detak = (now: number) => {
		if (!berjalan || document.hidden) {
			bingkai = 0;
			return;
		}
		if (!videoSiap[aktif]) {
			const video = videoKe(aktif);
			if (video?.duration) {
				produk[aktif].style.setProperty(
					"--isi",
					Math.min(1, video.currentTime / video.duration).toFixed(4),
				);
			} else if (now - terakhir > 6000) {
				videoSiap[aktif] = true;
				terakhir = now;
			}
		} else {
			const progres = (now - terakhir) / 7000;
			if (progres >= 1) {
				if (!satuVideo) {
					ganti(aktif + 1);
					return;
				}
				terakhir = now;
			}
			produk[aktif].style.setProperty("--isi", Math.max(0, progres).toFixed(4));
		}
		bingkai = requestAnimationFrame(detak);
	};
	const henti = () => {
		const video = lapis[aktif].querySelector<HTMLVideoElement>("video");
		if (video?.getAttribute("src")) video.pause();
		if (bingkai) cancelAnimationFrame(bingkai);
		bingkai = 0;
		if (!video || !bolehVideo || videoSiap[aktif]) {
			jeda = performance.now() - terakhir;
		}
	};
	lapis.forEach((el, i) => {
		const video = el.querySelector<HTMLVideoElement>("video");
		if (!video) return;
		video.addEventListener("playing", () => {
			el.classList.add("sw-main");
			if (i === aktif) gambarKe((aktif + 1) % produk.length);
		});
		video.addEventListener("ended", () => {
			if (i === aktif && !satuVideo) ganti(aktif + 1);
		});
		video.addEventListener("error", () => {
			if (!video.getAttribute("src")) return;
			videoSiap[i] = true;
			if (i === aktif) terakhir = performance.now();
		});
	});
	produk.forEach((el, i) => {
		el.addEventListener("pointerenter", (event) => {
			if (event instanceof PointerEvent && event.pointerType === "mouse") {
				ganti(i);
			}
		});
		el.addEventListener("focusin", () => ganti(i));
	});
	ganti(0);
	if ("IntersectionObserver" in window) {
		new IntersectionObserver(
			([entri]) => {
				terlihat = entri.isIntersecting;
				berjalan = terlihat;
				if (berjalan) {
					aktifkanVideo();
					mulai();
				} else henti();
			},
			{ threshold: 0.15 },
		).observe(panggung);
	}
	document.addEventListener("visibilitychange", () => {
		if (document.hidden) henti();
		else {
			aktifkanVideo();
			mulai();
		}
	});
	const siapkanVideo = () => {
		mulai();
		jalankanSaatIdle(() => {
			siapIdle = true;
			aktifkanVideo();
		});
	};
	if (document.readyState === "complete") siapkanVideo();
	else window.addEventListener("load", siapkanVideo, { once: true });
}

const artisPanggung = document.querySelector<HTMLElement>(
	"[data-artis-panggung]",
);
const artisJalur =
	artisPanggung?.querySelector<HTMLElement>(".sw-artis__jalur");
const venuePita = document.querySelector<HTMLElement>(".sw-artis__pita");
const venueJudul = document.querySelector<HTMLElement>("#sw-judul-artis");
const venueLead =
	venueJudul?.parentElement?.querySelector<HTMLElement>(".sw-lp-lead");
const englishPortfolio = document.documentElement.lang === "en";
if (venuePita && venueJudul && venueLead) {
	const icon = venuePita.querySelector("svg")?.cloneNode(true);
	venuePita.replaceChildren(
		...(icon ? [icon] : []),
		document.createTextNode(
			englishPortfolio ? "Our venue collection" : "Pilihan venue pernikahan",
		),
	);
	const intro = document.createElement("span");
	intro.textContent = englishPortfolio ? "Find a " : "Temukan ";
	const focus = document.createElement("span");
	focus.className = "sw-t-script";
	focus.textContent = "venue";
	const ending = document.createElement("span");
	ending.className = "sw-t-bold";
	ending.textContent = englishPortfolio
		? " for your special day"
		: " untuk hari istimewa";
	venueJudul.replaceChildren(intro, focus, ending);
	venueLead.textContent = englishPortfolio
		? "Loading venues..."
		: "Memuat pilihan venue...";
}
if (artisPanggung && artisJalur) {
	artisPanggung.setAttribute("aria-busy", "true");
	artisPanggung.setAttribute(
		"aria-label",
		englishPortfolio ? "Wedding venues" : "Pilihan venue pernikahan",
	);
	artisJalur.replaceChildren();
	artisPanggung.style.minHeight = "12rem";

	const tampilkanVenue = async () => {
		try {
			const response = await fetch("/api/portfolio/venues", {
				headers: { Accept: "application/json" },
			});
			if (!response.ok) {
				throw new Error(`Venue request failed with status ${response.status}.`);
			}
			const payload: unknown = await response.json();
			if (
				!payload ||
				typeof payload !== "object" ||
				!("venues" in payload) ||
				!Array.isArray(payload.venues)
			) {
				throw new TypeError("Venue response has an invalid shape.");
			}
			const venues = payload.venues.filter(
				(venue): venue is { name: string; location: string; image: string } =>
					typeof venue === "object" &&
					venue !== null &&
					"name" in venue &&
					typeof venue.name === "string" &&
					"location" in venue &&
					typeof venue.location === "string" &&
					"image" in venue &&
					typeof venue.image === "string",
			);
			if (venues.length === 0) {
				throw new Error("No active venues with images are available.");
			}

			const items = venues.map((venue) => {
				const item = document.createElement("li");
				item.className = "sw-artis__item";
				const figure = document.createElement("figure");
				figure.className = "sw-artis__kartu";
				const image = document.createElement("img");
				image.src = venue.image;
				image.alt = englishPortfolio
					? `${venue.name} wedding venue`
					: `Venue pernikahan ${venue.name}`;
				image.width = 480;
				image.height = 640;
				image.loading = "lazy";
				image.decoding = "async";
				const caption = document.createElement("figcaption");
				const city = document.createElement("span");
				city.className = "sw-artis__acara";
				city.textContent =
					venue.location ||
					(englishPortfolio
						? "Location not listed"
						: "Lokasi belum dicantumkan");
				const name = document.createElement("span");
				name.className = "sw-artis__nama";
				name.textContent = venue.name;
				caption.append(city, name);
				figure.append(image, caption);
				item.append(figure);
				return item;
			});
			const copies = items.map((item) => {
				const duplicate = item.cloneNode(true) as HTMLElement;
				duplicate.setAttribute("aria-hidden", "true");
				duplicate.querySelector("img")?.setAttribute("alt", "");
				return duplicate;
			});
			artisJalur.replaceChildren(...items, ...copies);
			initInfiniteCarousel(artisPanggung, artisJalur);
			artisPanggung.style.minHeight = "";
			artisPanggung.setAttribute("aria-busy", "false");
			if (venueLead) {
				venueLead.textContent = englishPortfolio
					? "Explore venues with settings and locations to match the celebration you have in mind."
					: "Jelajahi pilihan venue dengan suasana dan lokasi yang sesuai dengan konsep perayaan Anda.";
			}
			window.dispatchEvent(new Event("resize"));
		} catch (error) {
			console.error("Portfolio venues could not be loaded.", error);
			artisPanggung.style.minHeight = "";
			artisPanggung.setAttribute("aria-busy", "false");
			if (venueLead) {
				venueLead.textContent = englishPortfolio
					? "Venue information is temporarily unavailable. "
					: "Informasi venue belum tersedia saat ini. ";
				const link = document.createElement("a");
				link.href = "/venues";
				link.textContent = englishPortfolio
					? "Browse all venues"
					: "Lihat semua venue";
				link.className = "sw-tbl sw-tbl--kedua";
				venueLead.append(link);
			}
		}
	};

	if ("IntersectionObserver" in window) {
		const venueObserver = new IntersectionObserver(
			([entry]) => {
				if (!entry.isIntersecting) return;
				venueObserver.disconnect();
				void tampilkanVenue();
			},
			{ rootMargin: "500px 0px" },
		);
		venueObserver.observe(artisPanggung);
	} else {
		void tampilkanVenue();
	}
}

const komposit = [...document.querySelectorAll<HTMLElement>(".sw-komposit")];
const lebarScrub = window.matchMedia("(min-width: 961px)");
const laporan = document.querySelector<HTMLElement>(".sw-bt__laporan");
const layarLaporan = laporan?.querySelector<HTMLElement>(".sw-ipad__layar");
const gambarLaporan = layarLaporan?.querySelector<HTMLImageElement>("img");
let bungkusLaporan: HTMLElement | null = null;
let aturTinggi: (() => void) | null = null;
if (!reduceMotion && laporan && layarLaporan && gambarLaporan) {
	bungkusLaporan = document.createElement("div");
	laporan.parentElement?.insertBefore(bungkusLaporan, laporan);
	bungkusLaporan.append(laporan);
	laporan.style.position = "sticky";
	const atur = () => {
		if (!bungkusLaporan) return;
		const faktor = lebarScrub.matches ? 1.5 : 1.3;
		const atas = window.innerHeight / 2 - laporan.offsetHeight / 2;
		bungkusLaporan.style.height = `${
			laporan.offsetHeight + window.innerHeight * faktor
		}px`;
		laporan.style.top = `${atas}px`;
	};
	aturTinggi = atur;
	atur();
	if (!gambarLaporan.complete) gambarLaporan.addEventListener("load", atur);
}
let antreScrub = false;
const jalankanScrub = () => {
	antreScrub = false;
	if (reduceMotion) return;
	const tinggi = window.innerHeight;
	if (lebarScrub.matches) {
		komposit.forEach((el) => {
			const kotak = el.getBoundingClientRect();
			const progres = Math.min(
				1,
				Math.max(0, (0.95 * tinggi - kotak.top) / (0.65 * tinggi)),
			);
			[...el.querySelectorAll<HTMLElement>(".sw-kp-kartu")].forEach(
				(elKartu, i) => {
					elKartu.style.transform = `translateY(${((1 - progres) * (26 + i * 18)).toFixed(1)}px)`;
				},
			);
		});
	} else {
		komposit.forEach((el) => {
			el.querySelectorAll<HTMLElement>(".sw-kp-kartu").forEach((elKartu) => {
				elKartu.style.transform = "";
			});
		});
	}
	if (bungkusLaporan && laporan && layarLaporan && gambarLaporan) {
		const jarak = tinggi * (lebarScrub.matches ? 1.5 : 1.3);
		const atas = tinggi / 2 - laporan.offsetHeight / 2;
		const progres = Math.min(
			1,
			Math.max(0, (atas - bungkusLaporan.getBoundingClientRect().top) / jarak),
		);
		const geser = Math.max(
			0,
			gambarLaporan.offsetHeight - layarLaporan.clientHeight,
		);
		gambarLaporan.style.transform = `translateY(${(-progres * geser).toFixed(1)}px)`;
	}
};
const mintaScrub = () => {
	if (!antreScrub) {
		antreScrub = true;
		requestAnimationFrame(jalankanScrub);
	}
};
if (!reduceMotion) {
	window.addEventListener("scroll", mintaScrub, { passive: true });
	window.addEventListener("resize", () => {
		aturTinggi?.();
		mintaScrub();
	});
	lebarScrub.addEventListener("change", () => {
		aturTinggi?.();
		mintaScrub();
	});
	mintaScrub();
}

document
	.querySelectorAll<HTMLButtonElement>("[data-jeda]")
	.forEach((tombolJeda) => {
		const target = document.querySelector<HTMLElement>(
			tombolJeda.dataset.jeda || "",
		);
		if (!target) return;
		const label = tombolJeda.getAttribute("aria-label") || "";
		const labelLanjut =
			tombolJeda.dataset.ariaLanjut || label.replace(/^Jeda /, "Lanjutkan ");
		tombolJeda.addEventListener("click", () => {
			const jeda = target.classList.toggle("sw-dijeda");
			tombolJeda.setAttribute("aria-pressed", String(jeda));
			tombolJeda.setAttribute("aria-label", jeda ? labelLanjut : label);
			tombolJeda.innerHTML = `<svg aria-hidden="true" class="sw-ikon"><use href="#sw-i-${jeda ? "play" : "pause"}"></use></svg>`;
		});
	});

const saring = [
	...document.querySelectorAll<HTMLButtonElement>("[data-saring]"),
];
const katalog = document.querySelector<HTMLElement>(".sw-marquee--katalog");
const desain = [...document.querySelectorAll<HTMLElement>(".sw-desain-kartu")];
const tautanKatalog = document.querySelector<HTMLElement>(
	"[data-tautan-katalog]",
);
saring.forEach((chip) => {
	chip.addEventListener("click", () => {
		const kunci = chip.dataset.saring || "semua";
		saring.forEach((el) => {
			el.setAttribute("aria-pressed", String(el === chip));
		});
		desain.forEach((el) => {
			const gaya = ` ${el.dataset.gaya || ""} `;
			el.hidden = !(kunci === "semua" || gaya.includes(` ${kunci} `));
		});
		katalog?.classList.toggle("sw-diam", kunci !== "semua");
		if (katalog) katalog.scrollLeft = 0;
		if (tautanKatalog) {
			tautanKatalog.setAttribute(
				"href",
				kunci === "semua" ? "/design" : `/design?style=${kunci}`,
			);
		}
	});
});

document.querySelectorAll<HTMLElement>(".sw-marquee").forEach((marquee) => {
	marquee.addEventListener("focusin", (event) => {
		if (!fokusTerlihat(event.target)) return;
		marquee.classList.add("sw-marquee--fokus");
		if (!(event.target instanceof Element)) return;
		const el = event.target.closest<HTMLElement>(".sw-desain-kartu");
		el?.scrollIntoView({ block: "nearest", inline: "nearest" });
	});
	marquee.addEventListener("focusout", (event) => {
		if (marquee.contains(event.relatedTarget as Node | null)) return;
		marquee.classList.remove("sw-marquee--fokus");
		marquee.scrollLeft = 0;
	});
});

const ctaHP = document.querySelector<HTMLElement>(".sw-cta-hp");
if (ctaHP && "IntersectionObserver" in window) {
	const zona = new Map<Element, boolean>();
	const perbaruiCTA = () => {
		const ada = [...zona.values()].some(Boolean);
		ctaHP.classList.toggle("sw-tampil", !ada);
	};
	const pengamatCTA = new IntersectionObserver((entries) => {
		entries.forEach((entry) => {
			zona.set(
				entry.target,
				entry.isIntersecting &&
					entry.target instanceof HTMLElement &&
					entry.target.offsetParent !== null,
			);
		});
		perbaruiCTA();
	});
	document
		.querySelectorAll<HTMLElement>(
			".sw-hero__aksi, .sw-bt__cta, .sw-harga__kaki, .sw-penutup, .sw-kaki-hal, [data-ajakan]",
		)
		.forEach((el) => {
			pengamatCTA.observe(el);
		});
	perbaruiCTA();
	document.addEventListener("focusin", (event) => {
		if (
			!window.matchMedia("(max-width: 899px)").matches ||
			!ctaHP.classList.contains("sw-tampil") ||
			ctaHP.contains(event.target as Node) ||
			!fokusTerlihat(event.target) ||
			!(event.target instanceof HTMLElement)
		) {
			return;
		}
		const bawah = ctaHP.getBoundingClientRect().top - 12;
		const kotak = event.target.getBoundingClientRect();
		if (kotak.bottom > bawah && kotak.top < window.innerHeight) {
			window.scrollBy(0, kotak.bottom - bawah);
		}
	});
}

const angka = document.querySelector<HTMLElement>(".sw-angka[data-target]");
if (angka && !reduceMotion && "IntersectionObserver" in window) {
	const target = Number(angka.dataset.target || 0);
	const awal = performance.now();
	const durasi = 1800;
	const detakAngka = (now: number) => {
		const progres = Math.min(1, (now - awal) / durasi);
		const nilai = Math.round(target * (1 - (1 - progres) ** 3));
		angka.textContent = String(nilai).replace(/\B(?=(\d{3})+(?!\d))/g, ".");
		if (progres < 1) requestAnimationFrame(detakAngka);
	};
	new IntersectionObserver(
		([entri], pengamat) => {
			if (entri.isIntersecting) {
				pengamat.disconnect();
				requestAnimationFrame(detakAngka);
			}
		},
		{ threshold: 0.4 },
	).observe(angka);
}

siap = true;
