import { state, getSpecialtyMap } from "./dokterService.js";
import { toIsoDate, toJakartaDate } from "../utils/jakarta-date.js";

export const DEFAULT_DOCTOR_PHOTO = new URL(
    "../../images/default.png",
    import.meta.url,
).href;

export function getLocale() {
    return document.documentElement.lang?.toLowerCase().startsWith("en")
        ? "en"
        : "id";
}

export const I18N = {
    id: {
        days: {
            1: "Senin",
            2: "Selasa",
            3: "Rabu",
            4: "Kamis",
            5: "Jumat",
            6: "Sabtu",
            7: "Minggu",
        },
        dayList: [
            "Senin",
            "Selasa",
            "Rabu",
            "Kamis",
            "Jumat",
            "Sabtu",
            "Minggu",
        ],
        generalSpecialist: "Spesialis Umum",
        scheduleNotAvailable: "Jadwal belum tersedia",
        doctorPhoto: "Foto Dokter",
        checkProfile: "Cek Profil",
        makeAppointment: "Buat Janji",
        doctorSchedule: "Jadwal Dokter",
        doctorNotFoundTitle: "Dokter Tidak Ditemukan",
        doctorNotFoundDesc:
            "Maaf, kami tidak dapat menemukan dokter atau poliklinik yang sesuai dengan pencarian atau filter Anda. Silakan coba kata kunci, spesialisasi, atau poliklinik lain.",
        doctorsUnavailableTitle: "Data Dokter Belum Dapat Dimuat",
        doctorsUnavailableDesc:
            "Maaf, layanan jadwal dokter sedang mengalami gangguan. Silakan coba lagi beberapa saat lagi.",
        retry: "Coba Lagi",
        loadingDoctors: "Memuat data dokter...",
        modalScheduleNotAvailable:
            "Jadwal praktik belum tersedia untuk saat ini.",
        paginationInputTitle: "Ketik halaman lalu Enter",
        clinicResult: "Hasil Pencarian Klinik:",
        nameResult: "Hasil Pencarian Nama:",
        searchResult: "Hasil Pencarian:",
        specialty: "Spesialisasi:",
        selectSpecialty: "Pilih Spesialisasi",
        doctorsAvailable: "dokter tersedia",
        removeFilter: "Hapus filter",
        removeSpecialtyFilter: "Hapus filter spesialisasi",
        removePoliFilter: "Hapus filter poliklinik",
        clearKeyword: "Hapus kata kunci",
        poliNotFound: "Poliklinik tidak ditemukan.",
        poliUnavailable: "Daftar poliklinik belum tersedia.",
        profileLoading: "Memuat profil dokter...",
        profileEmpty: "Informasi profil dokter belum tersedia.",
        profileNotFound: "Profil dokter belum tersedia.",
        profileUnavailable:
            "Profil belum dapat dimuat. Silakan coba lagi nanti.",
        bookSlot: "Booking",
        clickToBook: "Klik untuk booking",
        confirmBookingTitle: "Konfirmasi Janji Dokter",
        nextUpcomingDate: "Jadwal Terdekat",
        proceedToRegOnline: "Lanjut ke Pendaftaran",
        bookingClinic: "Poliklinik",
        bookingTime: "Jam Praktik",
        bookingSession: "Sesi",
        sessionPrefix: "Sesi",
        bookingDate: "Tanggal Periksa",
        bookingNotice:
            "Anda akan diarahkan ke portal Registrasi Online RS St. Elisabeth dengan rincian jadwal yang terisi otomatis.",
    },
    en: {
        days: {
            1: "Monday",
            2: "Tuesday",
            3: "Wednesday",
            4: "Thursday",
            5: "Friday",
            6: "Saturday",
            7: "Sunday",
        },
        dayList: [
            "Monday",
            "Tuesday",
            "Wednesday",
            "Thursday",
            "Friday",
            "Saturday",
            "Sunday",
        ],
        generalSpecialist: "General Practitioner",
        scheduleNotAvailable: "Schedule not available",
        doctorPhoto: "Doctor's Photo",
        checkProfile: "View Profile",
        makeAppointment: "Book Appointment",
        doctorSchedule: "Doctor Schedule",
        doctorNotFoundTitle: "Doctor Not Found",
        doctorNotFoundDesc:
            "Sorry, we could not find any doctors or clinics matching your search or filters. Please try a different keyword, specialty, or clinic.",
        doctorsUnavailableTitle: "Doctor Information Could Not Be Loaded",
        doctorsUnavailableDesc:
            "Sorry, the doctor schedule service is temporarily unavailable. Please try again in a moment.",
        retry: "Try Again",
        loadingDoctors: "Loading doctors data...",
        modalScheduleNotAvailable:
            "Practice schedule is not available at the moment.",
        paginationInputTitle: "Type page and press Enter",
        clinicResult: "Clinic Search Results:",
        nameResult: "Name Search Results:",
        searchResult: "Search Results:",
        specialty: "Specialty:",
        selectSpecialty: "Select Specialty",
        doctorsAvailable: "doctors available",
        removeFilter: "Remove filter",
        removeSpecialtyFilter: "Remove specialty filter",
        removePoliFilter: "Remove clinic filter",
        clearKeyword: "Clear keyword",
        poliNotFound: "No clinic found.",
        poliUnavailable: "Clinic list is not available yet.",
        profileLoading: "Loading doctor profile...",
        profileEmpty: "Doctor profile information is not available yet.",
        profileNotFound: "Doctor profile is not available.",
        profileUnavailable:
            "The profile could not be loaded. Please try again later.",
        bookSlot: "Book",
        clickToBook: "Click to book",
        confirmBookingTitle: "Doctor Appointment Confirmation",
        nextUpcomingDate: "Next Available Date",
        proceedToRegOnline: "Proceed to Registration",
        bookingClinic: "Outpatient Clinic",
        bookingTime: "Practice Hours",
        bookingSession: "Session",
        sessionPrefix: "Session",
        bookingDate: "Examination Date",
        bookingNotice:
            "You will be redirected to the RS St. Elisabeth Online Registration portal with pre-filled appointment details.",
    },
};

export function t(key) {
    const locale = getLocale();
    return I18N[locale]?.[key] ?? I18N["id"][key];
}

export function escapeHtml(value) {
    return String(value ?? "").replace(
        /[&<>"']/g,
        (character) =>
            ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#39;",
            })[character],
    );
}

/** Alamat portal RegOnline dari config/services.php, disisipkan oleh halaman dokter. */
export function getRegOnlineUrl() {
    return (
        document.querySelector('meta[name="regonline-url"]')?.content ||
        "https://regonline.rs-elisabeth.com"
    );
}

export function calculateNextDate(targetDayNumber, timeSlotStr = "", instant = new Date()) {
    // Jadwal praktik memakai WIB, jadi zona waktu perangkat pengunjung tidak boleh ikut menentukan harinya
    const now = toJakartaDate(instant);
    // JavaScript getUTCDay(): 0 is Sunday, 1 is Monday ... 6 is Saturday
    const currentDayNumber = now.getUTCDay() === 0 ? 7 : now.getUTCDay();

    let daysUntil = parseInt(targetDayNumber, 10) - currentDayNumber;
    if (daysUntil < 0) {
        daysUntil += 7;
    } else if (daysUntil === 0 && timeSlotStr) {
        // Cek jika jam praktik hari ini sudah lewat
        const parts = timeSlotStr.split("-");
        const endPart = (parts[1] || parts[0]).trim();
        const timeMatch = endPart.match(/(\d{1,2})[:.](\d{2})/);
        if (timeMatch) {
            const endHour = parseInt(timeMatch[1], 10);
            const endMin = parseInt(timeMatch[2], 10);
            const slotEndTime = new Date(now);
            slotEndTime.setUTCHours(endHour, endMin, 0, 0);
            if (now > slotEndTime) {
                // Jam praktik hari ini sudah lewat, jadwalkan minggu depan
                daysUntil = 7;
            }
        }
    }

    const targetDate = new Date(now);
    targetDate.setUTCDate(now.getUTCDate() + daysUntil);
    const dateIso = toIsoDate(targetDate);

    const locale = getLocale();
    const formatted = new Intl.DateTimeFormat(
        locale === "en" ? "en-US" : "id-ID",
        {
            weekday: "long",
            day: "numeric",
            month: "long",
            year: "numeric",
            timeZone: "UTC",
        },
    ).format(targetDate);

    return {
        dateIso,
        formatted,
        isToday: daysUntil === 0,
    };
}

let isBookingPrefillListenerBound = false;
let isBookingModalTransitioning = false;

function cleanupOrphanModalBackdrops() {
    if (!document.querySelector(".modal.show")) {
        document.querySelectorAll(".modal-backdrop").forEach((el) => el.remove());
        document.body.classList.remove("modal-open");
        document.body.style.removeProperty("overflow");
        document.body.style.removeProperty("padding-right");
    }
}

function showBookingModalSafely(bookingModalEl) {
    if (!bookingModalEl || !window.bootstrap?.Modal || isBookingModalTransitioning) {
        return;
    }

    const activeModal = Array.from(document.querySelectorAll(".modal.show")).find(
        (el) => el !== bookingModalEl,
    );

    if (!activeModal) {
        window.bootstrap.Modal.getOrCreateInstance(bookingModalEl).show();
        return;
    }

    const activeInstance = window.bootstrap.Modal.getOrCreateInstance(activeModal);
    isBookingModalTransitioning = true;

    const hideThenOpen = () => {
        let opened = false;
        const openTarget = () => {
            if (opened) return;
            opened = true;
            isBookingModalTransitioning = false;
            window.bootstrap.Modal.getOrCreateInstance(bookingModalEl).show();
        };

        activeModal.addEventListener("hidden.bs.modal", openTarget, { once: true });
        activeInstance.hide();

        window.setTimeout(() => {
            if (!activeModal.classList.contains("show")) {
                openTarget();
            }
        }, 450);
    };

    if (activeInstance._isTransitioning) {
        activeModal.addEventListener("shown.bs.modal", hideThenOpen, { once: true });
    } else {
        hideThenOpen();
    }
}

function syncBookingPrefillState() {
    const toggle = document.getElementById("bookingPrefillToggle");
    const fieldsContainer = document.getElementById("bookingPrefillFields");
    if (!toggle || !fieldsContainer) return;

    const enabled = toggle.checked;
    fieldsContainer.hidden = !enabled;

    ["bookingInputRm", "bookingInputDob", "bookingInputWa"].forEach((id) => {
        const input = document.getElementById(id);
        if (!input) return;
        input.disabled = !enabled;
        input.required = enabled;
    });

    const inputCb = document.getElementById("bookingInputCb");
    if (inputCb) inputCb.disabled = !enabled;
}

// Dipanggil saat modal dibuka dan ditutup agar pasien tidak melihat sisa isian dari sesi sebelumnya
function resetBookingPrefillState() {
    const toggle = document.getElementById("bookingPrefillToggle");
    if (toggle) toggle.checked = false;

    [
        "bookingInputRm",
        "bookingInputDob",
        "bookingInputWa",
        "bookingInputCb",
    ].forEach((id) => {
        const input = document.getElementById(id);
        if (input) input.value = "";
    });

    syncBookingPrefillState();
}

function initBookingPrefillToggle() {
    const toggle = document.getElementById("bookingPrefillToggle");
    const modalEl = document.getElementById("bookingConfirmModal");

    if (!isBookingPrefillListenerBound && toggle) {
        toggle.addEventListener("change", syncBookingPrefillState);
        modalEl?.addEventListener("hidden.bs.modal", () => {
            resetBookingPrefillState();
            cleanupOrphanModalBackdrops();
        });
        isBookingPrefillListenerBound = true;
    }

    resetBookingPrefillState();
}

export function openBookingModal(bookingData) {
    if (!bookingData) return;

    initBookingPrefillToggle();

    const nextDate = calculateNextDate(
        bookingData.dayNumber,
        bookingData.timeSlot,
    );

    const formTgl = document.getElementById("bookingFormTgl");
    const formPoli = document.getElementById("bookingFormPoli");
    const formDokter = document.getElementById("bookingFormDokter");
    const formSesi = document.getElementById("bookingFormSesi");

    if (formTgl) formTgl.value = nextDate.dateIso;
    if (formPoli) formPoli.value = bookingData.poliCode || "";
    if (formDokter) formDokter.value = bookingData.paramedicCode || "";
    if (formSesi) formSesi.value = String(bookingData.sesi || 1);

    const photoImg = document.querySelector("#bookingModalDoctorPhoto img");
    if (photoImg) {
        photoImg.src = `https://mobile.rs-elisabeth.com/paramedic/webp/${encodeURIComponent(bookingData.paramedicCode)}.webp`;
        photoImg.alt = bookingData.paramedicName || t("doctorPhoto");
        photoImg.onerror = function () {
            this.onerror = null;
            this.src = DEFAULT_DOCTOR_PHOTO;
        };
    }

    const nameEl = document.getElementById("bookingModalDoctorName");
    if (nameEl) nameEl.textContent = bookingData.paramedicName || "-";

    const specEl = document.getElementById("bookingModalDoctorSpec");
    if (specEl) specEl.textContent = bookingData.specialtyName || "-";

    const poliEl = document.getElementById("bookingModalPoliName");
    if (poliEl) poliEl.textContent = bookingData.poliName || "-";

    const timeEl = document.getElementById("bookingModalTime");
    if (timeEl) timeEl.textContent = bookingData.timeSlot || "-";

    const sessionEl = document.getElementById("bookingModalSession");
    if (sessionEl) {
        const sesiNumber = bookingData.sesi || 1;
        sessionEl.textContent = `${t("sessionPrefix")} ${sesiNumber}`;
    }

    const dateFormattedEl = document.getElementById(
        "bookingModalDateFormatted",
    );
    if (dateFormattedEl) dateFormattedEl.textContent = nextDate.formatted;

    const modalEl = document.getElementById("bookingConfirmModal");
    showBookingModalSafely(modalEl);
}

export function renderProfile(status, profile = null) {
    const notice = document.getElementById("doctor-profile-status");
    const sectionsWrapper = document.getElementById("doctor-profile-sections");
    const bioSection = document.getElementById("doctor-section-bio");
    const bioEl = document.getElementById("doctor-profile-bio");
    const specSection = document.getElementById("doctor-section-specializations");
    const specList = document.getElementById("doctor-profile-specializations");
    const eduSection = document.getElementById("doctor-section-education");
    const eduList = document.getElementById("doctor-profile-education");
    const certSection = document.getElementById("doctor-section-certifications");
    const certList = document.getElementById("doctor-profile-certifications");

    if (bioEl) bioEl.textContent = "";
    if (specList) specList.innerHTML = "";
    if (eduList) eduList.innerHTML = "";
    if (certList) certList.innerHTML = "";

    if (bioSection) bioSection.hidden = true;
    if (specSection) specSection.hidden = true;
    if (eduSection) eduSection.hidden = true;
    if (certSection) certSection.hidden = true;
    if (sectionsWrapper) sectionsWrapper.hidden = true;

    if (status !== "ready" || !profile) {
        if (notice) {
            notice.textContent = t(
                {
                    loading: "profileLoading",
                    not_found: "profileNotFound",
                    unavailable: "profileUnavailable",
                }[status] ?? "profileEmpty",
            );
            notice.className = `doctor-profile-status ${
                status === "unavailable" ? "is-error" : status === "loading" ? "is-loading" : "is-empty"
            }`;
            notice.hidden = false;
        }
        return;
    }

    const name = document.getElementById("namaDokter");
    if (name && profile.name) name.textContent = profile.name;
    const specialty = document.querySelector("#detailDokter .speciality-title");
    if (specialty && profile.specialty_name) {
        specialty.textContent = profile.specialty_name;
    }

    let renderedSections = 0;

    // 1. Biografi / Tentang Dokter
    const bioText = typeof profile.bio === "string" ? profile.bio.trim() : "";
    if (bioText && bioEl && bioSection) {
        bioEl.textContent = bioText;
        bioSection.hidden = false;
        renderedSections++;
    }

    // 2. Fokus Keahlian / Subspesialisasi (Chip)
    const specializations = Array.isArray(profile.specializations)
        ? profile.specializations.filter((item) => typeof item === "string" && item.trim() !== "")
        : [];
    if (specializations.length > 0 && specList && specSection) {
        const frag = document.createDocumentFragment();
        specializations.forEach((label) => {
            const li = document.createElement("li");
            li.className = "doctor-skill-chip";
            li.textContent = label.trim();
            frag.appendChild(li);
        });
        specList.appendChild(frag);
        specSection.hidden = false;
        renderedSections++;
    }

    // 3. Riwayat Pendidikan (Timeline vertikal)
    const educationItems = Array.isArray(profile.education)
        ? profile.education.filter(
              (item) =>
                  item &&
                  typeof item === "object" &&
                  ((typeof item.institution === "string" && item.institution.trim() !== "") ||
                      (typeof item.degree === "string" && item.degree.trim() !== "")),
          )
        : [];
    if (educationItems.length > 0 && eduList && eduSection) {
        const frag = document.createDocumentFragment();
        educationItems.forEach((item) => {
            const degree = typeof item.degree === "string" ? item.degree.trim() : "";
            const institution = typeof item.institution === "string" ? item.institution.trim() : "";
            const year = typeof item.year === "string" ? item.year.trim() : "";

            const li = document.createElement("li");
            li.className = "doctor-timeline-item";

            const body = document.createElement("div");
            body.className = "doctor-timeline-body";

            const header = document.createElement("div");
            header.className = "doctor-timeline-head";

            const primary = document.createElement("strong");
            primary.className = "doctor-timeline-primary";
            primary.textContent = degree || institution;
            header.appendChild(primary);

            if (year) {
                const yearBadge = document.createElement("span");
                yearBadge.className = "doctor-meta-year";
                yearBadge.textContent = year;
                header.appendChild(yearBadge);
            }

            body.appendChild(header);

            if (degree && institution) {
                const secondary = document.createElement("div");
                secondary.className = "doctor-timeline-secondary";
                secondary.textContent = institution;
                body.appendChild(secondary);
            }

            li.appendChild(body);
            frag.appendChild(li);
        });
        eduList.appendChild(frag);
        eduSection.hidden = false;
        renderedSections++;
    }

    // 4. Sertifikat & Penghargaan (Daftar opsional)
    const certifications = Array.isArray(profile.certifications)
        ? profile.certifications.filter(
              (item) => item && typeof item === "object" && typeof item.title === "string" && item.title.trim() !== "",
          )
        : [];
    if (certifications.length > 0 && certList && certSection) {
        const frag = document.createDocumentFragment();
        certifications.forEach((item) => {
            const title = item.title.trim();
            const issuer = typeof item.issuer === "string" ? item.issuer.trim() : "";
            const year = typeof item.year === "string" ? item.year.trim() : "";

            const li = document.createElement("li");
            li.className = "doctor-cert-item";

            const iconWrap = document.createElement("span");
            iconWrap.className = "doctor-cert-icon";
            iconWrap.setAttribute("aria-hidden", "true");
            iconWrap.innerHTML = '<i class="bi bi-award"></i>';

            const content = document.createElement("div");
            content.className = "doctor-cert-content";

            const head = document.createElement("div");
            head.className = "doctor-cert-head";

            const titleEl = document.createElement("strong");
            titleEl.className = "doctor-cert-title";
            titleEl.textContent = title;
            head.appendChild(titleEl);

            if (year) {
                const yearBadge = document.createElement("span");
                yearBadge.className = "doctor-meta-year";
                yearBadge.textContent = year;
                head.appendChild(yearBadge);
            }

            content.appendChild(head);

            if (issuer) {
                const issuerEl = document.createElement("div");
                issuerEl.className = "doctor-cert-issuer";
                issuerEl.textContent = issuer;
                content.appendChild(issuerEl);
            }

            li.appendChild(iconWrap);
            li.appendChild(content);
            frag.appendChild(li);
        });
        certList.appendChild(frag);
        certSection.hidden = false;
        renderedSections++;
    }

    if (renderedSections > 0) {
        if (sectionsWrapper) sectionsWrapper.hidden = false;
        if (notice) {
            notice.textContent = "";
            notice.hidden = true;
        }
    } else if (notice) {
        notice.textContent = t("profileEmpty");
        notice.className = "doctor-profile-status is-empty";
        notice.hidden = false;
    }
}

export function getSpecialtyName(specialtyCode) {
    let name = t("generalSpecialist");
    if (specialtyCode) {
        const map = getSpecialtyMap();
        if (map && map.has(String(specialtyCode))) {
            name = map.get(String(specialtyCode));
        } else {
            const option = Array.from(
                document.querySelectorAll(".clinic-option"),
            ).find((item) => item.dataset.code === String(specialtyCode));
            if (option) name = option.dataset.value;
        }
    }
    return name
        .toLowerCase()
        .split(" ")
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(" ");
}

/**
 * Renders the schedule grid for a doctor card.
 * Uses a responsive CSS grid that wraps naturally, no forced horizontal scroll.
 */
export function createScheduleGrid(dokter) {
    const schedule = dokter.schedule;
    const activeDays = state.days.filter((day) => schedule[day].length > 0);

    if (activeDays.length === 0) {
        return {
            html: `
                <div class="d-flex align-items-center justify-content-center flex-column py-4 bg-light rounded-3 w-100 h-100" style="border: 2px dashed rgba(0,0,0,0.05);">
                    <i class="fa-regular fa-calendar-xmark mb-2" style="font-size: 1.5rem; color: var(--secondary-color); opacity: 0.3;"></i>
                    <span class="text-muted small fw-medium">${t("scheduleNotAvailable")}</span>
                </div>
            `,
            gridStyle: "",
        };
    }

    let html = "";
    activeDays.forEach((day) => {
        let slotsHtml = "";
        schedule[day].forEach((item) => {
            const sessionList =
                Array.isArray(item.sessions) && item.sessions.length > 0
                    ? item.sessions
                    : item.jam.map((j, idx) => ({ jam: j, sesi: idx + 1 }));

            sessionList.forEach((slot) => {
                const jam = slot.jam;
                const sesiNumber = slot.sesi;
                if (slot.bookable === false) {
                    slotsHtml += `
                    <div class="jadwal-slot">
                        <div class="slot-content">
                            <span class="slot-time">
                                <i class="fa-regular fa-clock me-1"></i>${escapeHtml(jam)}
                            </span>
                            <span class="slot-klinik">${escapeHtml(item.serviceUnitName)}</span>
                        </div>
                    </div>
                `;
                    return;
                }
                slotsHtml += `
                    <button type="button" 
                        class="jadwal-slot jadwal-slot-interactive"
                        data-booking-doctor="${escapeHtml(dokter.paramedicCode)}"
                        data-booking-doctor-name="${escapeHtml(dokter.paramedicName)}"
                        data-booking-specialty="${escapeHtml(getSpecialtyName(dokter.specialtyCode))}"
                        data-booking-day="${day}"
                        data-booking-time="${escapeHtml(jam)}"
                        data-booking-poli="${escapeHtml(item.serviceUnitCode)}"
                        data-booking-poli-name="${escapeHtml(item.serviceUnitName)}"
                        data-booking-sesi="${sesiNumber}"
                        title="${escapeHtml(t("clickToBook"))}: ${escapeHtml(dokter.paramedicName)} (${t("days")[day]}, ${escapeHtml(jam)})">
                        <div class="slot-content">
                            <span class="slot-time">
                                <i class="fa-regular fa-clock me-1"></i>${escapeHtml(jam)}
                            </span>
                            <span class="slot-klinik">${escapeHtml(item.serviceUnitName)}</span>
                        </div>
                        <span class="slot-action-badge">
                            <i class="fa-solid fa-calendar-plus me-1"></i>${t("bookSlot")}
                        </span>
                    </button>
                `;
            });
        });
        html += `
            <div class="jadwal-day-col">
                <div class="jadwal-day-name">${t("days")[day]}</div>
                <div class="jadwal-slots">${slotsHtml}</div>
            </div>
        `;
    });

    return { html, gridStyle: "" };
}

export function createDoctorCard(dokter) {
    return `
        <div class="card shadow-sm border-0 mb-3 rounded-4 doctor-card-item">
            <div class="card-body p-3 p-md-4">
                <div class="row align-items-center">
                    <div class="col-12 col-md-4 col-xl-2 border-end text-center mb-3 mb-md-0 doctor-card-photo">
                        <div class="p-2 text-center">
                            <img
                                src="https://mobile.rs-elisabeth.com/paramedic/webp/${encodeURIComponent(dokter.paramedicCode)}.webp"
                                class="img-fluid mb-3 rounded-3"
                                style="width:165px;height:200px;object-fit:cover;object-position:top center;"
                                alt="${t("doctorPhoto")}"
                                data-doctor-photo>
                            <span class="badge bg-primary mb-3 d-none fw-bold">
                                    ${escapeHtml(getSpecialtyName(dokter.specialtyCode))}
                            </span>
                            <div class="container my-2 group-btn px-0">
                                <a 
                                    href='#' 
                                    class='btn-cek-profil'
                                    data-bs-toggle='modal'
                                    data-bs-target='#detailDokter'
                                    data-id='${escapeHtml(dokter.entry_id)}'
                                    data-jadwal=''>
                                    <i class="fa-regular fa-user" aria-hidden="true"></i>
                                    <span>${t("checkProfile")}</span>
                                </a>
                                <a
                                    href='${escapeHtml(getRegOnlineUrl())}'
                                    class='btn-buat-janji'
                                    target='_blank'
                                    rel='noopener'>
                                    <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                                    <span>${t("makeAppointment")}</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-8 col-xl-10 doctor-card-main">
                        <div class="container-fluid px-2 py-2">
                            <div class="dokter-header mb-0">
                                <h5 class="fw-bold mb-1">${escapeHtml(dokter.paramedicName)}</h5>
                                <span class="speciality-badge">
                                    <p class="speciality-title fw-bold">${escapeHtml(getSpecialtyName(dokter.specialtyCode))}</p>
                                </span>
                            </div>
                            <div class="jadwal-wrapper">
                                <h2 class="jadwal-title">
                                    <i class="fa-regular fa-calendar"></i>
                                    ${t("doctorSchedule")}
                                </h2>
                                <div class="jadwal-scroll">
                                    <div class="jadwal-grid" id="jadwalGrid-${escapeHtml(dokter.paramedicCode)}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
}

export function renderDoctorPage(onPageChange) {
    const container = document.getElementById("daftar-dokter");

    if (state.filteredDoctorList.length === 0) {
        container.innerHTML = `
            <div class="empty-state-container container text-center py-5 my-4 bg-white rounded-4 shadow-sm" style="max-width: 600px; border: 1px solid rgba(0,0,0,0.05);">
                <div class="empty-state-icon mb-4">
                    <i class="fa-solid fa-user-doctor" style="font-size: 4.5rem; color: var(--secondary-color); opacity: 0.2;"></i>
                </div>
                <h4 class="fw-bold text-dark mb-3">${t("doctorNotFoundTitle")}</h4>
                <p class="text-muted mb-0 mx-auto" style="max-width: 80%;">
                    ${t("doctorNotFoundDesc")}
                </p>
            </div>
        `;
        renderPagination(0, onPageChange);
        return;
    }

    const totalPages = Math.ceil(
        state.filteredDoctorList.length / state.itemsPerPage,
    );
    if (state.currentPage > totalPages) state.currentPage = totalPages;
    if (state.currentPage < 1) state.currentPage = 1;

    const startIndex = (state.currentPage - 1) * state.itemsPerPage;
    const pageItems = state.filteredDoctorList.slice(
        startIndex,
        startIndex + state.itemsPerPage,
    );

    container.innerHTML = pageItems.map(createDoctorCard).join("");

    pageItems.forEach((doctor) => {
        const grid = document.getElementById(
            `jadwalGrid-${doctor.paramedicCode}`,
        );
        if (grid) {
            const { html } = createScheduleGrid(doctor);
            grid.innerHTML = html;
            // No forced min-width; grid is now responsive
        }
    });

    renderPagination(totalPages, onPageChange);
}

export function renderPagination(totalPages, onPageChange) {
    let paginationContainer = document.getElementById("doctorPagination");

    if (!paginationContainer) {
        paginationContainer = document.createElement("nav");
        paginationContainer.id = "doctorPagination";
        document
            .getElementById("daftar-dokter")
            .insertAdjacentElement("afterend", paginationContainer);
    }

    if (totalPages <= 1) {
        paginationContainer.innerHTML = "";
        return;
    }

    // --- Dynamic Sliding Window Pagination Logic (±2 Sibling) ---
    let pages = [];
    if (totalPages <= 8) {
        for (let i = 1; i <= totalPages; i++) pages.push(i);
    } else {
        const delta = 2; // ±2 tetangga aktif
        let left = state.currentPage - delta;
        let right = state.currentPage + delta;

        // Normalisasi batas agar minimal ada 5 angka berurutan di awal/akhir
        if (left <= 3) {
            left = 1;
            right = Math.max(5, right);
        }
        if (right >= totalPages - 2) {
            right = totalPages;
            left = Math.min(left, totalPages - 4);
        }

        // Susun array halaman dengan penanda jump input
        if (left > 1) {
            pages.push(1);
            if (left > 2) {
                pages.push("INPUT");
            }
        }

        for (let i = left; i <= right; i++) {
            pages.push(i);
        }

        if (right < totalPages) {
            if (right < totalPages - 1) {
                pages.push("INPUT_2");
            }
            pages.push(totalPages);
        }
    }

    let pagesHtml = "";
    pages.forEach((p) => {
        if (p === "INPUT" || p === "INPUT_2") {
            pagesHtml += `
                <li class="page-item">
                    <input type="number" class="page-link pagination-input jump-page-input" placeholder="..." min="1" max="${totalPages}" title="${t("paginationInputTitle")}">
                </li>
            `;
        } else {
            pagesHtml += `
                <li class="page-item ${p === state.currentPage ? "active" : ""}">
                    <button class="page-link" data-page="${p}">${p}</button>
                </li>
            `;
        }
    });

    paginationContainer.innerHTML = `
        <ul class="pagination custom-pagination justify-content-center mt-4 mb-5">
            <li class="page-item ${state.currentPage === 1 ? "disabled" : ""}">
                <button class="page-link" data-page="${state.currentPage - 1}">&laquo;</button>
            </li>
            ${pagesHtml}
            <li class="page-item ${state.currentPage === totalPages ? "disabled" : ""}">
                <button class="page-link" data-page="${state.currentPage + 1}">&raquo;</button>
            </li>
        </ul>
    `;

    // Click events for buttons
    paginationContainer.querySelectorAll("button.page-link").forEach((btn) => {
        btn.addEventListener("click", (e) => {
            const targetPage = parseInt(e.currentTarget.dataset.page);
            if (!targetPage || targetPage < 1 || targetPage > totalPages)
                return;
            onPageChange(targetPage);
        });
    });

    // Enter event for inputs
    paginationContainer
        .querySelectorAll(".jump-page-input")
        .forEach((input) => {
            input.addEventListener("keypress", (e) => {
                if (e.key === "Enter") {
                    e.preventDefault();
                    const targetPage = parseInt(e.target.value);
                    if (
                        targetPage &&
                        targetPage >= 1 &&
                        targetPage <= totalPages
                    ) {
                        onPageChange(targetPage);
                    } else if (targetPage) {
                        // Reset to empty if invalid page
                        e.target.value = "";
                    }
                }
            });
            // Clear placeholder on focus for cleaner UX
            input.addEventListener("focus", (e) => {
                e.target.placeholder = "";
            });
            input.addEventListener("blur", (e) => {
                e.target.placeholder = "...";
                e.target.value = ""; // clear typed text if they didn't press enter
            });
        });
}

export function showLoading() {
    const container = document.getElementById("daftar-dokter");
    if (container) {
        container.innerHTML = `
            <div class="doctor-state container text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-2 text-muted">${t("loadingDoctors")}</p>
            </div>
        `;
    }
    const pagination = document.getElementById("doctorPagination");
    if (pagination) pagination.innerHTML = "";
}

export function showError() {
    const container = document.getElementById("daftar-dokter");
    if (container) {
        container.innerHTML = `
            <div class="doctor-state empty-state-container container text-center py-5 my-4 bg-white rounded-4 shadow-sm" role="alert" style="max-width: 600px; border: 1px solid rgba(0,0,0,0.05);">
                <div class="empty-state-icon mb-4">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true" style="font-size: 4.5rem; color: var(--secondary-color); opacity: 0.2;"></i>
                </div>
                <h4 class="fw-bold text-dark mb-3">${t("doctorsUnavailableTitle")}</h4>
                <p class="text-muted mb-4 mx-auto" style="max-width: 80%;">
                    ${t("doctorsUnavailableDesc")}
                </p>
                <button type="button" class="btn btn-primary-custom" data-retry-doctors>
                    <i class="fa-solid fa-rotate-right me-2" aria-hidden="true"></i>${t("retry")}
                </button>
            </div>
        `;
    }
    const pagination = document.getElementById("doctorPagination");
    if (pagination) pagination.innerHTML = "";
}

/**
 * Ganti foto dokter yang gagal dimuat dengan foto bawaan. Event error tidak bubble, jadi ditangkap pada
 * fase capture; atribut onerror di HTML tidak dipakai karena diblokir Content-Security-Policy.
 */
export function bindDoctorPhotoFallback() {
    document.addEventListener(
        "error",
        (event) => {
            const photo = event.target;
            if (photo instanceof HTMLImageElement && photo.hasAttribute("data-doctor-photo")) {
                photo.removeAttribute("data-doctor-photo");
                photo.src = DEFAULT_DOCTOR_PHOTO;
            }
        },
        true,
    );
}

export function renderModal(doctorData) {
    const fotoDokter = document.getElementById("foto-dokter");

    if (fotoDokter) {
        fotoDokter.innerHTML = `
            <img src="https://mobile.rs-elisabeth.com/paramedic/webp/${encodeURIComponent(doctorData.paramedicCode)}.webp"
            alt="${t("doctorPhoto")}"
            data-doctor-photo>
        `;
    }

    const namaDokter = document.getElementById("namaDokter");
    if (namaDokter) {
        namaDokter.textContent = doctorData.paramedicName;
    }

    const specialtyBadge = document.querySelector(
        "#detailDokter .speciality-title",
    );
    if (specialtyBadge) {
        specialtyBadge.textContent = getSpecialtyName(doctorData.specialtyCode);
    }

    // Render schedule cards in modal — clean responsive grid layout
    let scheduleHtml = "";
    const schedule = doctorData.schedule;
    const activeDays = Object.entries(schedule).filter(
        ([, detail]) => detail.length > 0,
    );

    if (activeDays.length === 0) {
        scheduleHtml = `
            <div class="col-12">
                <div class="d-flex align-items-center justify-content-center flex-column py-5 bg-light rounded-3 w-100" style="border: 2px dashed rgba(0,0,0,0.05);">
                    <i class="fa-regular fa-calendar-xmark mb-3" style="font-size: 2rem; color: var(--secondary-color); opacity: 0.3;"></i>
                    <span class="text-muted fw-medium">${t("modalScheduleNotAvailable")}</span>
                </div>
            </div>
        `;
    } else {
        activeDays.forEach(([day, detail]) => {
            let timeSlotsHtml = "";
            detail.forEach((data) => {
                const sessionList =
                    Array.isArray(data.sessions) && data.sessions.length > 0
                        ? data.sessions
                        : data.jam.map((j, idx) => ({ jam: j, sesi: idx + 1 }));

                sessionList.forEach((slot) => {
                    const jam = slot.jam;
                    const sesiNumber = slot.sesi;
                    if (slot.bookable === false) {
                        timeSlotsHtml += `
                        <div class="modal-time-slot">
                            <div class="slot-content">
                                <span class="modal-slot-time">
                                    <i class="fa-regular fa-clock me-1"></i>${escapeHtml(jam)}
                                </span>
                                <span class="modal-slot-unit">${escapeHtml(data.serviceUnitName)}</span>
                            </div>
                        </div>
                    `;
                        return;
                    }
                    timeSlotsHtml += `
                        <button type="button"
                            class="modal-time-slot jadwal-slot-interactive"
                            data-booking-doctor="${escapeHtml(doctorData.paramedicCode)}"
                            data-booking-doctor-name="${escapeHtml(doctorData.paramedicName)}"
                            data-booking-specialty="${escapeHtml(getSpecialtyName(doctorData.specialtyCode))}"
                            data-booking-day="${day}"
                            data-booking-time="${escapeHtml(jam)}"
                            data-booking-poli="${escapeHtml(data.serviceUnitCode)}"
                            data-booking-poli-name="${escapeHtml(data.serviceUnitName)}"
                            data-booking-sesi="${sesiNumber}"
                            title="${escapeHtml(t("clickToBook"))}: ${escapeHtml(doctorData.paramedicName)} (${t("days")[day]}, ${escapeHtml(jam)})">
                            <div class="slot-content">
                                <span class="modal-slot-time">
                                    <i class="fa-regular fa-clock me-1"></i>${escapeHtml(jam)}
                                </span>
                                <span class="modal-slot-unit">${escapeHtml(data.serviceUnitName)}</span>
                            </div>
                            <span class="slot-action-badge">
                                <i class="fa-solid fa-calendar-plus me-1"></i>${t("bookSlot")}
                            </span>
                        </button>
                    `;
                });
            });

            scheduleHtml += `
                <div class="col-6 col-md-4 col-lg-3 mb-3">
                    <div class="modal-schedule-card">
                        <div class="modal-day-header">${t("dayList")[parseInt(day) - 1]}</div>
                        <div class="modal-time-list">
                            ${timeSlotsHtml}
                        </div>
                    </div>
                </div>
            `;
        });
    }

    const modalCards = document.getElementById("modal-schedule-cards");
    if (modalCards) {
        modalCards.innerHTML = scheduleHtml;
    }
}
