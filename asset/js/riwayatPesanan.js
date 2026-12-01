
document.addEventListener("DOMContentLoaded", () => {

    const searchInput = document.getElementById("searchOrder");
    const filterButtons = document.querySelectorAll(".filter-btn");
    const orderCards = document.querySelectorAll(".order-card");
    const noResult = document.getElementById("noSearchResult");

    let activeFilter = "semua";

    function filterOrders() {

        const keyword = searchInput.value
            .trim()
            .toLowerCase();

        let visibleCount = 0;

        orderCards.forEach(card => {

            const status = card.dataset.status;
            const search = card.dataset.search.toLowerCase();

            const matchStatus =
                activeFilter === "semua" ||
                status === activeFilter;

            const matchSearch =
                search.includes(keyword);

            const visible = matchStatus && matchSearch;

            card.style.display = visible ? "" : "none";

            if (visible) visibleCount++;

        });

        if (noResult) {
            noResult.hidden = visibleCount !== 0;
        }
    }

    searchInput?.addEventListener("input", filterOrders);

    filterButtons.forEach(button => {

        button.addEventListener("click", () => {

            filterButtons.forEach(item =>
                item.classList.remove("active")
            );

            button.classList.add("active");

            activeFilter = button.dataset.filter;

            filterOrders();

        });

    });

});
