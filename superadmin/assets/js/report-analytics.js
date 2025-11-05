// ================================
// Global search across all tables
// ================================
document.addEventListener("DOMContentLoaded", () => {
    const search = document.getElementById("globalSearch");
    if (!search) return;

    search.addEventListener("input", () => {
        const query = search.value.toLowerCase();
        document.querySelectorAll("table tbody tr").forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query) ? "" : "none";
        });
    });

    search.addEventListener("keydown", e => {
        if (e.key === "Escape") {
            search.value = "";
            search.dispatchEvent(new Event("input"));
        }
    });
});
