let slideIndex = 0;

function showSlides() {
    let slides = document.getElementsByClassName("slides");
    let dots = document.getElementsByClassName("dot");

    for (let i = 0; i < slides.length; i++) {
        slides[i].classList.remove("active");
    }

    for (let i = 0; i < dots.length; i++) {
        dots[i].classList.remove("active");
    }

    slideIndex++;
    if (slideIndex > slides.length) { slideIndex = 1; }

    slides[slideIndex - 1].classList.add("active");
    dots[slideIndex - 1].classList.add("active");

    setTimeout(showSlides, 3000); // Change slide every 3 seconds
}
function currentSlide(n) {
    slideIndex = n - 1; // Because array starts from 0
    showSlides();
}

showSlides();

function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    field.type = field.type === "password" ? "text" : "password";
}

function closeModal() {
    document.getElementById("confirmation-modal").style.display = "none";
}

document.getElementById("signup-form").addEventListener("submit", function (e) {
    e.preventDefault();
    this.reset();
    document.getElementById("confirmation-modal").style.display = "block";
});

window.onclick = function(event) {
    const modal = document.getElementById("confirmation-modal");
    if (event.target === modal) {
        modal.style.display = "none";
    }
};

  // Search functionality
document.getElementById("searchInput").addEventListener("input", filterProducts);

function filterProducts() {
    const brand = document.getElementById("brandFilter").value.toLowerCase();
    const searchQuery = document.getElementById("searchInput").value.toLowerCase();
    const sortValue = document.getElementById("sortSelect").value;

    let products = Array.from(document.querySelectorAll(".product-card"));

    products.forEach(product => {
        const productBrand = product.getAttribute("data-brand").toLowerCase();
        const productName = product.querySelector("h3").textContent.toLowerCase();

        const matchBrand = brand === "all" || productBrand === brand;
        const matchSearch = productName.includes(searchQuery);

        product.style.display = matchBrand && matchSearch ? "block" : "none";
    });

    // Sorting
    let visibleProducts = products.filter(p => p.style.display === "block");
    if (sortValue) {
        visibleProducts.sort((a, b) => {
            const priceA = parseFloat(a.getAttribute("data-price"));
            const priceB = parseFloat(b.getAttribute("data-price"));
            return sortValue === "lowToHigh" ? priceA - priceB : priceB - priceA;
        });

        const container = document.querySelector(".product-grid");
        visibleProducts.forEach(p => container.appendChild(p));
    }
}

document.getElementById("brandFilter").addEventListener("change", filterProducts);
document.getElementById("searchInput").addEventListener("input", filterProducts);
document.getElementById("sortSelect").addEventListener("change", filterProducts);
document.getElementById("searchButton").addEventListener("click", filterProducts);
document.getElementById("applyFilters").addEventListener("click", filterProducts);
document.getElementById("resetFilters").addEventListener("click", function() {
    document.getElementById("brandFilter").value = "all";
    document.getElementById("searchInput").value = "";
    document.getElementById("sortSelect").value = "";
    filterProducts();
});

function closeLogoutPopup() {
    document.getElementById("logoutPopup").style.display = "none";
    // Optional: remove URL parameter without reloading
    const url = new URL(window.location);
    url.searchParams.delete('logout');
    window.history.replaceState({}, document.title, url);
  }

  window.onload = function () {
    const params = new URLSearchParams(window.location.search);
    if (params.get("logout") === "1") {
        const popup = document.getElementById("logoutPopup");
        popup.style.display = "block";
        setTimeout(() => popup.style.display = "none", 4000); // Auto close after 4s
      }      
  };

  function togglePassword(id) {
    const field = document.getElementById(id);
    field.type = field.type === "password" ? "text" : "password";
  }

  function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    field.type = field.type === "password" ? "text" : "password";
}