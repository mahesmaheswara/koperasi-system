function initDropdown() {

    const dropdownToggles = document.querySelectorAll(".dropdown-toggle");

    dropdownToggles.forEach(toggle => {

        toggle.addEventListener("click", function () {

            const menu = this.nextElementSibling;

            if (menu) {
                menu.classList.toggle("show");
            }

        });

    });

}
