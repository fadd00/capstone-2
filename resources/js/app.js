import './bootstrap';

import Alpine from 'alpinejs';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import { animate } from 'motion';

window.Alpine = Alpine;
Alpine.start();

/**
 * 1. Native <dialog> confirmation handler for forms & buttons with [data-confirm]
 *    Replaces inline onsubmit="return confirm(...)" / onclick="return confirm(...)"
 */
function initConfirmDialog() {
    const dialog = document.getElementById('app-confirm-dialog');
    if (!dialog) return;

    const messageEl = dialog.querySelector('[data-confirm-message]');
    const titleEl = dialog.querySelector('[data-confirm-title]');
    let pendingForm = null;

    dialog.addEventListener('close', () => {
        if (dialog.returnValue === 'confirm' && pendingForm) {
            const formToSubmit = pendingForm;
            pendingForm = null;
            formToSubmit.dataset.confirmed = 'true';
            formToSubmit.submit();
        } else {
            pendingForm = null;
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        const message = form.dataset.confirm;
        if (!message || form.dataset.confirmed === 'true') return;

        event.preventDefault();
        pendingForm = form;
        if (titleEl) {
            titleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi Tindakan';
        }
        if (messageEl) {
            messageEl.textContent = message;
        }
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            form.dataset.confirmed = 'true';
            form.submit();
        }
    });
}

function initAttendanceStatusPills() {
    const statusColors = {
        hadir: '#059669',
        izin: '#2563eb',
        sakit: '#f59e0b',
        alpha: '#e11d48',
    };
    const groups = new Map();

    document.querySelectorAll('input[type="radio"][data-attendance-status]').forEach((input) => {
        const scope = input.form || document;
        let groupsByName = groups.get(scope);
        if (!groupsByName) {
            groupsByName = new Map();
            groups.set(scope, groupsByName);
        }

        let group = groupsByName.get(input.name);
        if (!group) {
            group = [];
            groupsByName.set(input.name, group);
        }
        group.push(input);
    });

    groups.forEach((groupsByName) => {
        groupsByName.forEach((group) => {
            const syncPills = () => {
                group.forEach((radio) => {
                    const pill = radio.nextElementSibling;
                    if (!(pill instanceof HTMLSpanElement)) return;

                    const color = statusColors[radio.value.toLowerCase()];
                    if (radio.checked && color) {
                        pill.style.setProperty('background-color', color, 'important');
                        pill.style.setProperty('border-color', color, 'important');
                        pill.style.setProperty('color', '#ffffff', 'important');
                    } else {
                        pill.style.removeProperty('background-color');
                        pill.style.removeProperty('border-color');
                        pill.style.removeProperty('color');
                    }
                });
            };

            group.forEach((radio) => radio.addEventListener('change', syncPills));
            syncPills();
        });
    });
}

function initIndonesianFormValidation() {
    const isFormControl = (el) =>
        el instanceof HTMLInputElement ||
        el instanceof HTMLSelectElement ||
        el instanceof HTMLTextAreaElement;

    document.addEventListener('invalid', (event) => {
        const el = event.target;
        if (!isFormControl(el) || el.validity.customError) return;

        const { validity } = el;
        let message = '';

        if (validity.valueMissing) {
            if (el instanceof HTMLSelectElement || el.type === 'radio' || el.type === 'checkbox') {
                message = 'Silakan pilih salah satu opsi terlebih dahulu.';
            } else if (el.type === 'file') {
                message = 'Silakan pilih berkas terlebih dahulu.';
            } else {
                message = 'Kolom ini wajib diisi.';
            }
        } else if (validity.typeMismatch) {
            if (el.type === 'email') {
                message = 'Masukkan alamat email yang benar (contoh: nama@domain.com).';
            } else if (el.type === 'url') {
                message = 'Masukkan alamat tautan (URL) yang benar.';
            } else {
                message = 'Format isian belum sesuai.';
            }
        } else if (validity.tooShort) {
            message = `Isian minimal ${el.minLength} karakter.`;
        } else if (validity.tooLong) {
            message = `Isian maksimal ${el.maxLength} karakter.`;
        } else if (validity.rangeUnderflow) {
            message = `Nilai tidak boleh kurang dari ${el.min}.`;
        } else if (validity.rangeOverflow) {
            message = `Nilai tidak boleh lebih dari ${el.max}.`;
        } else if (validity.stepMismatch) {
            message = 'Angka yang dimasukkan tidak sesuai ketentuan.';
        } else if (validity.patternMismatch) {
            message = el.dataset.patternMessage || 'Format isian belum sesuai.';
        } else if (validity.badInput) {
            message = el.type === 'number' ? 'Masukkan angka yang benar.' : 'Isian tidak valid.';
        }

        if (message) {
            el.setCustomValidity(message);
        }
    }, true);

    const clearValidity = (event) => {
        const el = event.target;
        if (!isFormControl(el) || el.hasAttribute('data-date-of-birth')) return;
        if (el.validity.customError) {
            el.setCustomValidity('');
        }
    };

    document.addEventListener('input', clearValidity, true);
    document.addEventListener('change', clearValidity, true);
}

function initDateOfBirthValidation() {
    document.querySelectorAll('input[data-date-of-birth]').forEach((input) => {
        const validate = () => {
            const isFutureDate = input.max && input.value && input.value > input.max;
            input.setCustomValidity(isFutureDate ? 'Tanggal lahir tidak boleh melebihi tanggal hari ini.' : '');
        };

        input.addEventListener('input', validate);
        input.addEventListener('change', validate);
        input.form?.addEventListener('submit', validate);
    });
}

/**
 * 2. Native <dialog> bridge for custom event-driven modals (e.g., Breeze profile delete)
 */
function initAppModals() {
    const dialogs = document.querySelectorAll('dialog[data-modal-name]');
    if (!dialogs.length) return;

    dialogs.forEach((dialog) => {
        if (dialog.dataset.initialShow === 'true' && typeof dialog.showModal === 'function') {
            dialog.showModal();
            animateDialogContent(dialog);
        }

        // Light-dismiss fallback for browsers without native closedby="any"
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close('cancel');
            }
        });

        dialog.querySelectorAll('[data-dialog-close]').forEach((btn) => {
            btn.addEventListener('click', () => dialog.close('cancel'));
        });
    });

    window.addEventListener('open-modal', (event) => {
        const name = event.detail;
        const target = document.querySelector(`dialog[data-modal-name="${CSS.escape(String(name))}"]`);
        if (target && typeof target.showModal === 'function' && !target.open) {
            target.showModal();
            animateDialogContent(target);
        }
    });

    window.addEventListener('close-modal', (event) => {
        const name = event.detail;
        const target = document.querySelector(`dialog[data-modal-name="${CSS.escape(String(name))}"]`);
        if (target && target.open) {
            target.close('cancel');
        }
    });
}

function animateDialogContent(dialog) {
    const content = dialog.firstElementChild;
    if (!content || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    animate(content, { opacity: [0, 1], y: [10, 0] }, {
        duration: 0.24,
        ease: [0.22, 1, 0.36, 1],
    });
}

/**
 * 3. Native Popover dropdown state sync + viewport-safe fallback positioning
 */
function initPopoverDropdowns() {
    const supportsPopover = Object.hasOwn(HTMLElement.prototype, 'popover');
    const supportsAnchor = typeof CSS !== 'undefined' && CSS.supports('position-area', 'block-end');

    document.querySelectorAll('[data-popover-trigger]').forEach((trigger) => {
        const targetId = trigger.getAttribute('popovertarget') || trigger.getAttribute('aria-controls');
        if (!targetId) return;
        const menu = document.getElementById(targetId);
        if (!menu) return;

        const positionFallback = () => {
            if (supportsAnchor) return;
            const rect = trigger.getBoundingClientRect();
            const menuRect = menu.getBoundingClientRect();
            const margin = 8;
            let top = rect.bottom + margin;
            let left = rect.right - menuRect.width;

            if (top + menuRect.height > window.innerHeight - margin) {
                top = Math.max(margin, rect.top - menuRect.height - margin);
            }
            left = Math.max(margin, Math.min(left, window.innerWidth - menuRect.width - margin));

            menu.style.top = `${top}px`;
            menu.style.left = `${left}px`;
        };

        if (supportsPopover) {
            menu.addEventListener('toggle', (event) => {
                const isOpen = event.newState === 'open';
                trigger.setAttribute('aria-expanded', String(isOpen));
                if (isOpen) {
                    positionFallback();
                }
            });
        } else {
            // Lightweight fallback for pre-Baseline browsers without Popover API
            trigger.addEventListener('click', (event) => {
                event.stopPropagation();
                const willOpen = !menu.classList.contains('is-open');
                menu.classList.toggle('is-open', willOpen);
                trigger.setAttribute('aria-expanded', String(willOpen));
                if (willOpen) {
                    positionFallback();
                }
            });
            document.addEventListener('click', (event) => {
                if (!menu.contains(event.target) && !trigger.contains(event.target)) {
                    menu.classList.remove('is-open');
                    trigger.setAttribute('aria-expanded', 'false');
                }
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && menu.classList.contains('is-open')) {
                    menu.classList.remove('is-open');
                    trigger.setAttribute('aria-expanded', 'false');
                    trigger.focus();
                }
            });
        }
    });
}

/**
 * 4. Accessible mobile sidebar drawer (inert background, focus management, Escape)
 */
function initSidebarDrawer() {
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('app-sidebar-backdrop');
    const shell = document.getElementById('app-shell');
    const openBtn = document.getElementById('sidebar-open-btn');
    const closeBtn = document.getElementById('sidebar-close-btn');
    if (!sidebar || !openBtn || !shell) return;

    const desktopQuery = window.matchMedia('(min-width: 1024px)');
    let isOpen = false;

    const setDrawerState = (open) => {
        isOpen = open;
        if (desktopQuery.matches) {
            sidebar.classList.remove('-translate-x-full');
            sidebar.removeAttribute('aria-modal');
            sidebar.removeAttribute('role');
            shell.inert = false;
            backdrop?.classList.add('hidden');
            openBtn.setAttribute('aria-expanded', 'false');
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                animate(sidebar, { opacity: 1 }, { duration: 0.18, ease: 'easeOut' });
            }
            return;
        }

        sidebar.classList.toggle('translate-x-0', open);
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop?.classList.toggle('hidden', !open);
        openBtn.setAttribute('aria-expanded', String(open));
        shell.inert = open;
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            animate(sidebar, { opacity: open ? [0.94, 1] : [1, 0.96] }, {
                duration: 0.2,
                ease: 'easeOut',
            });
        }

        if (open) {
            sidebar.setAttribute('role', 'dialog');
            sidebar.setAttribute('aria-modal', 'true');
            closeBtn?.focus();
        } else {
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
            openBtn.focus();
        }
    };

    openBtn.addEventListener('click', () => setDrawerState(true));
    closeBtn?.addEventListener('click', () => setDrawerState(false));
    backdrop?.addEventListener('click', () => setDrawerState(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen && !desktopQuery.matches) {
            setDrawerState(false);
        }
    });

    desktopQuery.addEventListener('change', () => setDrawerState(false));
}

/**
 * 5. Accessible password visibility toggle (aria-pressed)
 */
function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const inputId = button.getAttribute('data-password-toggle');
        const input = inputId ? document.getElementById(inputId) : null;
        if (!input) return;

        button.addEventListener('click', () => {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(!showing));
            button.setAttribute('aria-label', showing ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
            button.textContent = showing ? 'Tampilkan' : 'Sembunyikan';
        });
    });
}

/**
 * 6. Geolocation GPS check-in handler (replaces inline <script> & alert())
 */
function initGeolocationButtons() {
    document.querySelectorAll('[data-geo-trigger]').forEach((button) => {
        const latInput = document.getElementById(button.dataset.geoLat || 'latitude');
        const lngInput = document.getElementById(button.dataset.geoLng || 'longitude');
        const statusEl = document.getElementById(button.dataset.geoStatus || 'geo-status');
        if (!latInput || !lngInput) return;

        const announce = (msg, isError = false) => {
            if (!statusEl) return;
            statusEl.textContent = msg;
            statusEl.className = isError
                ? 'text-xs text-red-700 mt-2'
                : 'text-xs text-emerald-700 mt-2';
        };

        button.addEventListener('click', () => {
            if (!('geolocation' in navigator)) {
                announce('Browser tidak mendukung layanan geolokasi.', true);
                return;
            }

            button.disabled = true;
            announce('Mengambil lokasi GPS...');

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    latInput.value = position.coords.latitude.toFixed(7);
                    lngInput.value = position.coords.longitude.toFixed(7);
                    button.disabled = false;
                    announce('Lokasi GPS berhasil diambil.');
                },
                (error) => {
                    button.disabled = false;
                    const geoErrorMessages = {
                        1: 'Izin lokasi ditolak. Aktifkan izin lokasi (GPS) di pengaturan browser, lalu coba lagi.',
                        2: 'Lokasi tidak dapat ditemukan saat ini. Pastikan GPS aktif dan sinyal stabil, lalu coba lagi.',
                        3: 'Waktu pencarian lokasi habis. Silakan coba lagi di tempat dengan sinyal lebih baik.',
                    };
                    announce(
                        geoErrorMessages[error?.code] || 'Gagal mengambil lokasi GPS. Silakan coba lagi.',
                        true
                    );
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });

        button.closest('form')?.addEventListener('submit', (event) => {
            if ('geoOptional' in button.dataset) return; // mode bypass GPS (testing)
            if (!latInput.value || !lngInput.value) {
                event.preventDefault();
                announce('Ambil lokasi GPS terlebih dahulu sebelum check-in.', true);
                button.focus();
            }
        });
    });
}

function initServerCheckinClock() {
    const timeElement = document.querySelector('[data-checkin-time][data-server-time]');
    const dateElement = document.querySelector('[data-checkin-date]');
    const dayElement = document.querySelector('[data-checkin-day]');
    if (!timeElement || !dateElement || !dayElement) return;

    const serverTime = Number(timeElement.dataset.serverTime) * 1000;
    const startedAt = performance.now();
    const dateFormatter = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
    const dayFormatter = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        weekday: 'long',
    });
    const timeFormatter = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hourCycle: 'h23',
    });

    const updateClock = () => {
        const currentTime = new Date(serverTime + performance.now() - startedAt);
        dateElement.textContent = dateFormatter.format(currentTime);
        dayElement.textContent = dayFormatter.format(currentTime);
        timeElement.textContent = timeFormatter.format(currentTime);
    };

    updateClock();
    window.setInterval(updateClock, 1000);
}

// Foto bukti check-in wajib dari kamera live (getUserMedia), bukan dari galeri/file.
// Jepretan diperkecil ke JPEG <= 1600px lalu dimasukkan ke input file tersembunyi.
function initCheckinCamera() {
    const input = document.querySelector('[data-checkin-photo]');
    const root = document.querySelector('[data-camera]');
    if (!(input instanceof HTMLInputElement) || !root) return;

    const $ = (name) => root.querySelector(`[data-${name}]`);
    const openBtn = $('camera-open');
    const live = $('camera-live');
    const video = $('camera-video');
    const container = $('photo-preview-container');
    const preview = $('photo-preview');
    const status = $('camera-status');
    let stream = null;
    let facingMode = 'environment';
    let previewUrl = null;

    const stop = () => {
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        video.srcObject = null;
    };

    const open = async () => {
        status.textContent = '';
        if (!navigator.mediaDevices?.getUserMedia) {
            status.textContent = 'Browser tidak mendukung kamera. Gunakan Chrome/Safari terbaru melalui HTTPS.';
            return;
        }
        stop();
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { exact: facingMode }, width: { ideal: 1600 } }, audio: false })
                .catch(() => navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: facingMode }, width: { ideal: 1600 } }, audio: false }))
                .catch(() => navigator.mediaDevices.getUserMedia({ video: true, audio: false }));
        } catch (error) {
            const cameraErrorMessages = {
                NotAllowedError: 'Akses kamera ditolak. Izinkan kamera untuk situs ini di pengaturan browser, lalu coba lagi.',
                PermissionDeniedError: 'Akses kamera ditolak. Izinkan kamera untuk situs ini di pengaturan browser, lalu coba lagi.',
                NotFoundError: 'Kamera tidak ditemukan pada perangkat ini.',
                DevicesNotFoundError: 'Kamera tidak ditemukan pada perangkat ini.',
                NotReadableError: 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.',
                TrackStartError: 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.',
                SecurityError: 'Kamera hanya dapat dibuka melalui koneksi yang aman (HTTPS).',
            };
            status.textContent = cameraErrorMessages[error?.name]
                || 'Kamera tidak dapat dibuka. Pastikan perangkat memiliki kamera dan tidak sedang dipakai aplikasi lain.';
            return;
        }
        video.srcObject = stream;
        await video.play().catch(() => {});
        const switchBtn = $('camera-switch');
        if (switchBtn) switchBtn.textContent = facingMode === 'user' ? 'Kamera Belakang' : 'Kamera Depan';
        openBtn.classList.add('hidden');
        container.classList.add('hidden');
        live.classList.remove('hidden');
    };

    const shoot = async () => {
        if (!stream || !video.videoWidth) return;
        const scale = Math.min(1, 1600 / Math.max(video.videoWidth, video.videoHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
        if (!blob) return;

        const files = new DataTransfer();
        files.items.add(new File([blob], `checkin-${Date.now()}.jpg`, { type: 'image/jpeg' }));
        input.files = files.files;

        stop();
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(blob);
        preview.src = previewUrl;
        live.classList.add('hidden');
        container.classList.remove('hidden');
        status.textContent = '';
    };

    openBtn.addEventListener('click', open);
    $('photo-retake').addEventListener('click', () => {
        input.value = '';
        open();
    });
    $('camera-shoot').addEventListener('click', shoot);
    $('camera-switch').addEventListener('click', () => {
        facingMode = facingMode === 'environment' ? 'user' : 'environment';
        open();
    });

    input.form?.addEventListener('submit', (event) => {
        if (input.files?.length) return;
        event.preventDefault();
        status.textContent = 'Ambil foto bukti kehadiran dari kamera terlebih dahulu.';
        openBtn.focus();
    });
    window.addEventListener('pagehide', stop);
}

// Form santri/kegiatan: pilihan kelas hanya untuk tingkatan terpilih; takhassus/mahasiswa tanpa kelas.
function initKelasSelect() {
    const tingkatan = document.querySelector('[data-tingkatan-select]');
    const kelas = document.querySelector('[data-kelas-select]');
    if (!tingkatan || !kelas) return;

    const sync = () => {
        let any = false;
        kelas.querySelectorAll('option[data-tingkatan]').forEach((option) => {
            const match = option.dataset.tingkatan === tingkatan.value;
            option.hidden = option.disabled = !match;
            any ||= match;
            if (!match && option.selected) kelas.value = '';
        });
        kelas.disabled = !any;
        document.querySelector('[data-kelas-none]')?.classList.toggle('hidden', any || !tingkatan.value);
    };

    tingkatan.addEventListener('change', sync);
    sync();
}

// Form setoran/murojaah: surat -> ayat (dibatasi jumlah ayat) -> juz otomatis.
// Server menghitung ulang juz, jadi ini hanya bantuan tampilan.
function initTahfidzRange() {
    const root = document.querySelector('[data-tahfidz-range]');
    if (!root) return;

    const select = root.querySelector('[data-surah-select]');
    const start = root.querySelector('[data-ayat-start]');
    const end = root.querySelector('[data-ayat-end]');
    const info = root.querySelector('[data-surah-info]');
    const output = root.querySelector('[data-juz-output]');
    const juzStarts = JSON.parse(root.dataset.juzStarts);

    const juzOf = (surah, ayat) => {
        let juz = 1;
        juzStarts.forEach(([s, a], i) => {
            if (surah > s || (surah === s && ayat >= a)) juz = i + 1;
        });
        return juz;
    };

    const update = () => {
        const option = select.selectedOptions[0];
        const surah = Number(option?.dataset.number || 0);
        const total = Number(option?.dataset.ayat || 0);

        start.disabled = end.disabled = !surah;
        if (!surah) {
            info.textContent = 'Pilih surat terlebih dahulu untuk mengisi ayat.';
            output.textContent = '-';
            return;
        }

        start.max = end.max = String(total);
        end.min = start.value || '1';
        info.textContent = `${option.value} terdiri dari ${total} ayat.`;

        const from = Number(start.value);
        const to = Number(end.value || start.value);
        if (!from || from > total || to > total || to < from) {
            output.textContent = '-';
            return;
        }

        const juzFrom = juzOf(surah, from);
        const juzTo = juzOf(surah, to);
        output.textContent = juzFrom === juzTo ? `Juz ${juzFrom}` : `Juz ${juzFrom}–${juzTo} (dicatat Juz ${juzFrom})`;
    };

    select.addEventListener('change', () => {
        start.value = '';
        end.value = '';
        update();
        if (select.value) start.focus();
    });
    start.addEventListener('input', update);
    end.addEventListener('input', update);
    update();
}

function initMotionInteractions() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const cards = new Set(document.querySelectorAll(
        '#main-content [class*="grid"] > a, #main-content [class*="grid"] > article, #main-content [class*="grid"] > div[class*="border"], #main-content article'
    ));

    cards.forEach((card) => {
        card.addEventListener('pointerenter', () => {
            animate(card, { y: -3 }, { duration: 0.2, ease: 'easeOut' });
        });
        card.addEventListener('pointerleave', () => {
            animate(card, { y: 0 }, { duration: 0.22, ease: 'easeOut' });
        });
    });

    document.querySelectorAll('button[type="submit"]').forEach((button) => {
        button.addEventListener('pointerdown', () => {
            if (!button.disabled) {
                animate(button, { scale: [1, 0.97, 1] }, { duration: 0.22, ease: 'easeOut' });
            }
        });
    });
}

function initPageAnimations() {
    gsap.registerPlugin(ScrollTrigger);

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reducedMotion) {
        const lenis = new Lenis({
            autoRaf: false,
            smoothWheel: true,
            syncTouch: false,
        });

        lenis.on('scroll', ScrollTrigger.update);
        gsap.ticker.add((time) => lenis.raf(time * 1000));
        gsap.ticker.lagSmoothing(0);
        window.lenis = lenis;

        const heading = document.querySelector('.app-page-header h1');
        if (heading) {
            gsap.from(heading, {
                opacity: 0,
                y: 12,
                duration: 0.55,
                ease: 'power2.out',
                clearProps: 'opacity,transform',
            });
        }

        const cards = gsap.utils.toArray(
            '#main-content [class*="grid"] > a, #main-content [class*="grid"] > article, #main-content [class*="grid"] > div[class*="border"], #main-content article'
        );
        cards.forEach((card, index) => {
            gsap.from(card, {
                opacity: 0,
                y: 18,
                duration: 0.5,
                delay: Math.min(index % 4, 3) * 0.07,
                ease: 'power2.out',
                clearProps: 'opacity,transform',
                scrollTrigger: {
                    trigger: card,
                    start: 'top 94%',
                    once: true,
                },
            });
        });

        const tableRows = document.querySelectorAll('.responsive-table tbody tr');
        if (tableRows.length) {
            ScrollTrigger.batch(tableRows, {
                start: 'top 96%',
                once: true,
                onEnter: (batch) => {
                    gsap.from(batch, {
                        opacity: 0,
                        y: 12,
                        duration: 0.4,
                        stagger: 0.035,
                        ease: 'power2.out',
                        clearProps: 'opacity,transform',
                    });
                },
            });
        }

        document.querySelectorAll('#main-content form').forEach((element) => {
            gsap.from(element, {
                opacity: 0,
                y: 12,
                duration: 0.4,
                ease: 'power2.out',
                clearProps: 'opacity,transform',
                scrollTrigger: {
                    trigger: element,
                    start: 'top 96%',
                    once: true,
                },
            });
        });
    }

    window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
}

function initDashboardParallax() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const main = document.querySelector('.app-main');
    if (!main) return;

    const depthTargets = document.querySelectorAll(
        '#main-content [class*="grid"] > a, #main-content [class*="grid"] > article, #main-content [class*="grid"] > div[class*="border"], #main-content article, #main-content .max-w-7xl > [class~="bg-white"], #main-content .max-w-4xl > [class~="bg-white"], #main-content .max-w-3xl > [class~="bg-white"], #main-content .responsive-table-wrapper, #main-content section[aria-labelledby]'
    );
    let frame = 0;

    const updateParallax = () => {
        main.style.setProperty('--ambient-parallax-y', `${Math.min(window.scrollY * 0.12, 64)}px`);

        const viewportCenter = window.innerHeight / 2;
        depthTargets.forEach((element) => {
            const bounds = element.getBoundingClientRect();
            const distanceFromCenter = viewportCenter - (bounds.top + bounds.height / 2);
            const depth = Math.max(-8, Math.min(8, distanceFromCenter * 0.012));
            element.style.setProperty('--parallax-depth-y', `${depth}px`);
        });

        frame = 0;
    };

    const scheduleParallax = () => {
        if (!frame) frame = window.requestAnimationFrame(updateParallax);
    };

    window.addEventListener('scroll', scheduleParallax, { passive: true });
    window.addEventListener('resize', scheduleParallax, { passive: true });
    scheduleParallax();
}

/** Select bertanda data-auto-submit langsung mengirim form-nya saat diganti. */
function initAutoSubmitSelects() {
    document.querySelectorAll('select[data-auto-submit]').forEach((select) => {
        select.addEventListener('change', () => select.form?.requestSubmit());
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initAutoSubmitSelects();
    initConfirmDialog();
    initAttendanceStatusPills();
    initIndonesianFormValidation();
    initDateOfBirthValidation();
    initAppModals();
    initPopoverDropdowns();
    initSidebarDrawer();
    initPasswordToggles();
    initGeolocationButtons();
    initServerCheckinClock();
    initCheckinCamera();
    initTahfidzRange();
    initKelasSelect();
    if (document.body.dataset.simplePortal !== 'true') {
        initPageAnimations();
        initDashboardParallax();
        initMotionInteractions();
    }
});
