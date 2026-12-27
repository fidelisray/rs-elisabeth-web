/**
 * Tanggal dan jam di rumah sakit (WIB, UTC+7 tanpa waktu musim panas), bukan di perangkat pengunjung.
 * Nilai yang dikembalikan harus dibaca dengan metode getUTC* atau `timeZone: "UTC"`.
 */
const WIB_OFFSET_MS = 7 * 60 * 60 * 1000;

export function toJakartaDate(instant = new Date()) {
    return new Date(instant.getTime() + WIB_OFFSET_MS);
}

export function toIsoDate(jakartaDate) {
    return jakartaDate.toISOString().slice(0, 10);
}
