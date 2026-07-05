(function () {
    "use strict";

    const qs = (selector, root = document) => root.querySelector(selector);
    const qsa = (selector, root = document) => Array.from(root.querySelectorAll(selector));

    const QuinUI = {
        setTheme(themeName) {
            if (!themeName) return;

            document.body.setAttribute("data-qs-theme", themeName);
            localStorage.setItem("quin_theme", themeName);

            qsa("[data-qs-theme]").forEach((button) => {
                button.classList.toggle("active", button.getAttribute("data-qs-theme") === themeName);
            });
        },

        formatRupiah(value) {
            const numberValue = Number(value || 0);

            return new Intl.NumberFormat("id-ID", {
                style: "currency",
                currency: "IDR",
                maximumFractionDigits: 0
            }).format(numberValue);
        },

        scrollTop() {
            window.scrollTo({
                top: 0,
                behavior: "smooth"
            });
        }
    };

    window.QuinUI = QuinUI;

    document.addEventListener("DOMContentLoaded", function () {
        const spinner = qs("#spinner");
        const navbar = qs(".brand-navbar");
        const backToTop = qs(".back-to-top");
        const year = qs("#currentYear");
        const sessionToast = qs("#sessionToast");

        const savedTheme = localStorage.getItem("quin_theme");
        if (savedTheme) {
            document.body.setAttribute("data-qs-theme", savedTheme);
        }

        if (year) {
            year.textContent = new Date().getFullYear();
        }

        function hideSpinner() {
            if (spinner) {
                spinner.classList.remove("show");
            }
        }

        window.addEventListener("load", hideSpinner);
        setTimeout(hideSpinner, 700);

        function handleScrollState() {
            const isScrolled = window.scrollY > 24;

            if (navbar) {
                navbar.classList.toggle("is-scrolled", isScrolled);
                navbar.classList.toggle("shadow-sm", isScrolled);
            }

            if (backToTop) {
                if (window.scrollY > 320) {
                    backToTop.style.display = "inline-flex";
                } else {
                    backToTop.style.display = "none";
                }
            }
        }

        handleScrollState();
        window.addEventListener("scroll", handleScrollState, { passive: true });

        if (backToTop) {
            backToTop.addEventListener("click", function (event) {
                event.preventDefault();
                QuinUI.scrollTop();
            });
        }

        qsa("[data-qs-theme]").forEach((button) => {
            button.addEventListener("click", function () {
                QuinUI.setTheme(this.getAttribute("data-qs-theme"));
            });
        });

        qsa("[data-copy]").forEach((button) => {
            button.addEventListener("click", async function () {
                const text = this.getAttribute("data-copy");

                if (!text) return;

                try {
                    await navigator.clipboard.writeText(text);

                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fa fa-check me-2"></i>Tersalin';
                    this.classList.add("btn-success");

                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.classList.remove("btn-success");
                    }, 1300);
                } catch (error) {
                    console.warn("Gagal menyalin teks:", error);
                }
            });
        });

        qsa('a[href^="#"]').forEach((link) => {
            link.addEventListener("click", function (event) {
                const targetId = this.getAttribute("href");

                if (
                    !targetId ||
                    targetId === "#" ||
                    this.hasAttribute("data-bs-toggle") ||
                    this.hasAttribute("data-bs-target")
                ) {
                    return;
                }

                const target = qs(targetId);
                if (!target) return;

                event.preventDefault();
                target.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            });
        });

        qsa(".navbar-collapse .nav-link, .navbar-collapse .dropdown-item").forEach((link) => {
            link.addEventListener("click", function () {
                const navbarCollapse = qs("#navbarCollapse");

                if (navbarCollapse && navbarCollapse.classList.contains("show") && window.bootstrap) {
                    bootstrap.Collapse.getOrCreateInstance(navbarCollapse).hide();
                }
            });
        });

        qsa("form").forEach((form) => {
            form.addEventListener("submit", function () {
                const submitButton = form.querySelector('button[type="submit"]');

                if (!submitButton || submitButton.classList.contains("no-loading")) {
                    return;
                }

                submitButton.classList.add("is-loading");
                submitButton.disabled = true;

                if (!submitButton.dataset.originalText) {
                    submitButton.dataset.originalText = submitButton.innerHTML;
                }

                submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses...';
            });
        });

        qsa("[data-count-to]").forEach((counter) => {
            const target = parseInt(counter.getAttribute("data-count-to"), 10) || 0;
            const duration = parseInt(counter.getAttribute("data-duration"), 10) || 900;
            const startTime = performance.now();

            function updateCounter(currentTime) {
                const progress = Math.min((currentTime - startTime) / duration, 1);
                const currentValue = Math.floor(progress * target);

                counter.textContent = currentValue.toLocaleString("id-ID");

                if (progress < 1) {
                    requestAnimationFrame(updateCounter);
                }
            }

            requestAnimationFrame(updateCounter);
        });

        qsa(".btn-plus, .btn-minus").forEach((button) => {
            button.addEventListener("click", function () {
                const wrapper = this.closest(".quantity") || this.closest(".input-group") || this.parentElement;
                if (!wrapper) return;

                const input = wrapper.querySelector('input[type="number"], input');

                if (!input) return;

                const min = parseFloat(input.getAttribute("min")) || 0;
                const max = parseFloat(input.getAttribute("max")) || Infinity;
                const step = parseFloat(input.getAttribute("step")) || 1;
                const oldValue = parseFloat(input.value) || 0;

                let newValue = oldValue;

                if (this.classList.contains("btn-plus")) {
                    newValue = Math.min(oldValue + step, max);
                }

                if (this.classList.contains("btn-minus")) {
                    newValue = Math.max(oldValue - step, min);
                }

                input.value = newValue;
                input.dispatchEvent(new Event("change", { bubbles: true }));
            });
        });

        if ("IntersectionObserver" in window) {
            const revealObserver = new IntersectionObserver(
                function (entries) {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add("is-visible");
                            revealObserver.unobserve(entry.target);
                        }
                    });
                },
                {
                    threshold: 0.12,
                    rootMargin: "0px 0px -40px 0px"
                }
            );

            qsa(".qs-reveal, [data-reveal], .qs-stagger").forEach((element) => {
                revealObserver.observe(element);
            });
        } else {
            qsa(".qs-reveal, [data-reveal], .qs-stagger").forEach((element) => {
                element.classList.add("is-visible");
            });
        }

        if (window.bootstrap) {
            qsa('[data-bs-toggle="tooltip"]').forEach((element) => {
                bootstrap.Tooltip.getOrCreateInstance(element);
            });

            qsa(".toast").forEach((toastElement) => {
                if (toastElement.id === "sessionToast") {
                    bootstrap.Toast.getOrCreateInstance(toastElement).show();
                }
            });

            if (sessionToast) {
                bootstrap.Toast.getOrCreateInstance(sessionToast).show();
            }
        }
    });
})();


(function ($) {
    "use strict";

    if (!$) return;

    $(document).ready(function () {
        if ($.fn.owlCarousel) {
            $(".testimonial-carousel").owlCarousel({
                autoplay: true,
                smartSpeed: 1200,
                center: false,
                dots: true,
                loop: true,
                margin: 24,
                nav: true,
                navText: [
                    '<i class="fa fa-arrow-left"></i>',
                    '<i class="fa fa-arrow-right"></i>'
                ],
                responsiveClass: true,
                responsive: {
                    0: { items: 1 },
                    576: { items: 1 },
                    768: { items: 1 },
                    992: { items: 2 },
                    1200: { items: 2 }
                }
            });

            $(".vegetable-carousel, .product-carousel, .catalog-carousel").owlCarousel({
                autoplay: true,
                smartSpeed: 1200,
                center: false,
                dots: true,
                loop: true,
                margin: 24,
                nav: true,
                navText: [
                    '<i class="fa fa-arrow-left"></i>',
                    '<i class="fa fa-arrow-right"></i>'
                ],
                responsiveClass: true,
                responsive: {
                    0: { items: 1 },
                    576: { items: 1 },
                    768: { items: 2 },
                    992: { items: 3 },
                    1200: { items: 4 }
                }
            });
        }

        let videoSrc = "";

        $(".btn-play").on("click", function () {
            videoSrc = $(this).data("src") || "";
        });

        $("#videoModal").on("shown.bs.modal", function () {
            if (videoSrc) {
                $("#video").attr("src", videoSrc + "?autoplay=1&modestbranding=1&showinfo=0");
            }
        });

        $("#videoModal").on("hide.bs.modal", function () {
            $("#video").attr("src", "");
        });
    });
})(window.jQuery);
