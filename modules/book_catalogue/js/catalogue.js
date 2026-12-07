document.addEventListener('DOMContentLoaded', function () {

    // Replace missing book covers with the placeholder image.
    const bookImages = document.querySelectorAll('.book-image');

    bookImages.forEach(function (image) {

        image.addEventListener('error', function () {

            const fallbackImage = image.dataset.fallback;

            if (
                fallbackImage &&
                image.src !== new URL(fallbackImage, window.location.href).href
            ) {
                image.src = fallbackImage;
            }

        });

    });

});
