export function initInfiniteCarousel(
	container: HTMLElement,
	track: HTMLElement,
	scrollElement: HTMLElement = container,
): void {
	if (
		window.matchMedia("(prefers-reduced-motion: reduce)").matches ||
		!("IntersectionObserver" in window)
	) {
		return;
	}

	let items = [...track.children] as HTMLElement[];
	if (items.length < 2 || items.length % 2 !== 0) return;

	let halfWidth = 0;
	let centers: number[] = [];
	const smallScreen = window.matchMedia("(max-width: 899px)");
	const measure = () => {
		items = [...track.children] as HTMLElement[];
		halfWidth = track.scrollWidth / 2;
		centers = items.map((item) => item.offsetLeft + item.offsetWidth / 2);
		items.forEach((item) => {
			const image = item.querySelector<HTMLImageElement>("img");
			if (
				image &&
				!image.complete &&
				image.dataset.carouselMeasureBound !== "true"
			) {
				image.dataset.carouselMeasureBound = "true";
				image.addEventListener("load", measure, { once: true });
			}
		});
	};
	const tilt = () => {
		const width = container.clientWidth;
		if (!width) return;
		const focus = scrollElement.scrollLeft + width / 2;
		const angle = smallScreen.matches ? 18 : 24;
		items.forEach((item, index) => {
			const distance = Math.max(
				-1.25,
				Math.min(1.25, (centers[index] - focus) / (width / 2)),
			);
			item.style.transform = `rotateY(${(-distance * angle).toFixed(2)}deg) scale(${(0.9 + 0.12 * distance * distance).toFixed(3)})`;
		});
	};

	let pauseUntil = 0;
	let focusPaused = false;
	let frame = 0;
	let lastFrame = 0;
	let remainder = 0;
	const pauseAfterInteraction = () => {
		pauseUntil = Date.now() + 1500;
	};
	const tick = (now: number) => {
		const elapsed = lastFrame ? Math.min(64, now - lastFrame) : 16;
		lastFrame = now;
		if (!focusPaused && Date.now() > pauseUntil && halfWidth) {
			remainder += (32 * elapsed) / 1000;
			const distance = Math.floor(remainder);
			if (distance) {
				scrollElement.scrollLeft += distance;
				remainder -= distance;
			}
		}
		if (halfWidth && scrollElement.scrollLeft >= halfWidth) {
			scrollElement.scrollLeft -= halfWidth;
		}
		tilt();
		frame = requestAnimationFrame(tick);
	};
	const start = () => {
		if (!frame) {
			lastFrame = 0;
			frame = requestAnimationFrame(tick);
		}
	};
	const stop = () => {
		if (frame) {
			cancelAnimationFrame(frame);
			frame = 0;
		}
	};

	measure();
	tilt();
	new IntersectionObserver(([entry]) => {
		if (entry.isIntersecting) start();
		else stop();
	}).observe(container);
	window.addEventListener("resize", () => {
		measure();
		tilt();
	});
	container.addEventListener("touchstart", pauseAfterInteraction, {
		passive: true,
	});
	container.addEventListener("touchmove", pauseAfterInteraction, {
		passive: true,
	});
	container.addEventListener(
		"wheel",
		(event) => {
			if (Math.abs(event.deltaX) > Math.abs(event.deltaY)) {
				pauseAfterInteraction();
			}
		},
		{ passive: true },
	);
	container.addEventListener("focusin", (event) => {
		if (
			event.target instanceof Element &&
			event.target.matches(":focus-visible")
		) {
			focusPaused = true;
		}
	});
	container.addEventListener("focusout", () => {
		focusPaused = false;
	});
}
