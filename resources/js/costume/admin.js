// Generate color RGB
function randColorRGB() {
    return (
        "rgba(" +
        Math.floor(Math.random() * 255) +
        "," +
        Math.floor(Math.random() * 255) +
        "," +
        Math.floor(Math.random() * 255) +
        ", 1)"
    );
}

// Generate color HEX
function randColorHex() {
    return "#" + Math.floor(Math.random() * 16777215).toString(16);
}

// Read cookie by name
function readCookie(name) {
    var nameEQ = name + "=";
    var ca = document.cookie.split(";");
    for (var i = 0; i < ca.length; i++) {
        var c = ca[i];
        while (c.charAt(0) == " ") c = c.substring(1, c.length);
        if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length, c.length);
    }
    return null;
}

// Get XSRF token
function get_xsrf() {
    var xsrfToken = decodeURIComponent(readCookie("XSRF-TOKEN"));
    if (xsrfToken) {
        return xsrfToken;
    } else {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute("content");
    }
}

// Fungsi global dipakai oleh skrip halaman lain. Didaftarkan eksplisit karena
// berkas ini dibundel Vite (tidak lagi berupa skrip global langsung).
window.randColorRGB = randColorRGB;
window.randColorHex = randColorHex;
window.readCookie = readCookie;
window.get_xsrf = get_xsrf;
