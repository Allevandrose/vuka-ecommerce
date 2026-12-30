import "./bootstrap";
import Alpine from "alpinejs";
import Swal from "sweetalert2";

window.Swal = Swal;

window.Alpine = Alpine;

// Toast notification helper — VukaShop theme
window.showToast = function (message, type = "success") {
    const isSuccess = type === "success";
    const isError = type === "error";

    const Toast = Swal.mixin({
        toast: true,
        position: "top-end",
        showConfirmButton: false,
        showCloseButton: true,
        timer: 3500,
        timerProgressBar: true,
        padding: "14px 16px",
        width: "360px",
        customClass: {
            popup: `vk-toast vk-toast-${type}`,
            title: "vk-toast-title",
            closeButton: "vk-toast-close",
            icon: "vk-toast-icon",
            timerProgressBar: "vk-toast-progress",
        },
        didOpen: (toast) => {
            toast.addEventListener("mouseenter", Swal.stopTimer);
            toast.addEventListener("mouseleave", Swal.resumeTimer);
        },
    });

    Toast.fire({
        icon: type,
        title: message,
    });
};

// Handle flash messages
document.addEventListener("DOMContentLoaded", function () {
    const successMessage = document.querySelector('[data-swal="success"]');
    if (successMessage) {
        showToast(successMessage.dataset.message, "success");
    }

    const errorMessage = document.querySelector('[data-swal="error"]');
    if (errorMessage) {
        showToast(errorMessage.dataset.message, "error");
    }
});

document.addEventListener("alpine:init", () => {
    Alpine.store("navigation", {
        open: false,
        toggle() {
            this.open = !this.open;
        },
        close() {
            this.open = false;
        },
    });
});

Alpine.start();
