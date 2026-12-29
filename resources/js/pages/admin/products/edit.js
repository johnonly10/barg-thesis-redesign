$(function() {
    $('form').on('keydown', function(e) {
        if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') {
            e.preventDefault();
            return false;
        }
    });

    $("#myFile").on("change", function(e) {
        e.preventDefault();
        e.stopPropagation();
        const photofile = this.files[0];
        if (photofile) {
            const reader = new FileReader();
            reader.onload = function(event) {
                $("#preview-img").attr('src', event.target.result);
                $("#imgpreview").show();
            };
            reader.readAsDataURL(photofile);
        }
    });

    $("#gFile").on("change", function(e) {
        e.preventDefault();
        e.stopPropagation();

        const maxImages = 5;
        const existingImages = $('.gitems').length;
        const newFiles = Array.from(this.files);
        const totalImages = existingImages + newFiles.length;

        if (totalImages > maxImages) {
            alert(
                `You can only upload a maximum of ${maxImages} images. You already have ${existingImages} images.`
            );
            this.value = '';
            return;
        }

        newFiles.forEach((file, index) => {
            if (file.size > 5 * 1024 * 1024) {
                alert(`File ${file.name} exceeds 5MB limit!`);
                return;
            }

            const reader = new FileReader();
            reader.onload = function(event) {
                const newImageHtml = `
            <div class="item gitems gitems-new">
                <img src="${event.target.result}" class="effect8" alt="Gallery Image"
                    style="width: 100px; height: 100px; object-fit: cover;" />
                <p class="file-name-overlay">${file.name}</p>
                <button type="button" class="remove-upload" onclick="removeNewGalleryImage(this)">Remove</button>
            </div>
        `;
                $('#galUpload').before(newImageHtml);
            };
            reader.readAsDataURL(file);
        });

        setTimeout(() => {
            if ($('.gitems').length >= maxImages) {
                $('#galUpload').hide();
            }
        }, 100);
    });

    $("input[name='name']").on("input", function() {
        $("input[name='slug']").val(StringToSlug($(this).val()));
    });
});

function removeMainImage() {
    $('#imgpreview').hide();
    $('#preview-img').attr('src', '');
    $('#myFile').val('');
}

function removeGalleryImage(button, existingImage) {
    const galleryItem = $(button).closest('.gitems');

    $('<input>').attr({
        type: 'hidden',
        name: 'removed_images[]',
        value: existingImage
    }).appendTo('form');

    galleryItem.remove();

    if ($('.gitems').length < 5) {
        $('#galUpload').show();
    }
}

function removeNewGalleryImage(button) {
    const galleryItem = $(button).closest('.gitems-new');
    const fileName = galleryItem.find('.file-name-overlay').text();

    const fileInput = document.getElementById('gFile');
    const dt = new DataTransfer();
    const files = fileInput.files;

    for (let i = 0; i < files.length; i++) {
        if (files[i].name !== fileName) {
            dt.items.add(files[i]);
        }
    }
    fileInput.files = dt.files;

    galleryItem.remove();

    if ($('.gitems').length < 5) {
        $('#galUpload').show();
    }
}

function StringToSlug(Text) {
    return Text.toLowerCase()
        .replace(/[^\w ]+/g, "")
        .replace(/ +/g, "-");
}

$(document).ready(function() {
    const addVariantBtn = document.getElementById('add-variant-btn');
    const boxFields = document.getElementById('container-box');
    const mainFields = document.getElementById('main-fields');
    const variantsContainer = document.getElementById('variant-fields-container');

    function createVariantFields() {
        const selectedAttributeId = $("#product_attribute_select").val();
        const selectedAttributeName = $("#product_attribute_select option:selected").text();

        if (!selectedAttributeId) {
            alert("Please select a product attribute before adding a variant.");
            return;
        }

        const variantCount = variantsContainer.children.length + 1;

        const variantDiv = document.createElement('div');
        variantDiv.className = 'variant-fields';
        variantDiv.setAttribute('data-variant-index', variantCount);
        variantDiv.innerHTML = `
    <div class="variant-header flex justify-between items-center mb-4">
        <h3 class="text-lg font-semibold">Variant ${variantCount}</h3>
        <button type="button" class="remove-variant-btn btn btn-danger btn-sm"
                data-variant-index="${variantCount}">
            <i class="fas fa-times"></i> Remove
        </button>
    </div>
    <div>
        <input type="hidden" name="product_attribute_id[]" value="${selectedAttributeId}">
        <fieldset class="name">
            <div class="body-title mb-10 my-4">Variant for: ${selectedAttributeName}</div>
            <input type="text" name="variant_name[]" placeholder="Variant Name" required>
        </fieldset>
        <fieldset class="name">
            <div class="body-title mb-10 my-4">Variant Description (Optional)</div>
            <textarea class="mb-10" style="font-size: 14px;" name="variant_description[]" placeholder="Enter variant description (optional)" rows="3"></textarea>
        </fieldset>
        <fieldset class="name">
            <div class="body-title mb-10 my-4">Variant Price <span class="tf-color-1">*</span></div>
            <input class="mb-10" type="text" placeholder="Enter price" name="variant_price[]"
                tabindex="0" aria-required="true" required>
        </fieldset>
        <fieldset class="name">
            <div class="body-title mb-10 my-4">Variant Quantity <span class="tf-color-1">*</span></div>
            <input type="number" name="variant_quantity[]" placeholder="Variant Quantity" required>
        </fieldset>
    </div>
`;

        // Insert at the beginning (top) of the container
        variantsContainer.insertBefore(variantDiv, variantsContainer.firstChild);

        const removeBtn = variantDiv.querySelector('.remove-variant-btn');
        removeBtn.addEventListener('click', () => {
            variantsContainer.removeChild(variantDiv);
            updateMainFieldsVisibility();
            showContainer();
            updateVariantNumbers();
        });

        updateMainFieldsVisibility();
        showContainer();
        updateVariantNumbers();
    }

    function updateVariantNumbers() {
        const variants = variantsContainer.querySelectorAll('.variant-fields');
        variants.forEach((variant, index) => {
            const variantHeader = variant.querySelector('.variant-header h3');
            if (variantHeader) {
                variantHeader.textContent = `Variant ${index + 1}`;
            }
            variant.setAttribute('data-variant-index', index + 1);
            const removeBtn = variant.querySelector('.remove-variant-btn');
            if (removeBtn) {
                removeBtn.setAttribute('data-variant-index', index + 1);
            }
        });
    }

    function showContainer() {
        if (variantsContainer.children.length > 0) {
            boxFields.style.display = 'block';
        } else {
            boxFields.style.display = 'none';
        }
    }

    function updateMainFieldsVisibility() {
        if (variantsContainer.children.length > 0) {
            mainFields.style.display = 'none';
        } else {
            mainFields.style.display = 'block';
        }
    }

    // Handle existing variant removal/archive
    $(document).on('click', '.remove-variant-btn, .archive-variant-btn', function() {
        const variantDiv = $(this).closest('.variant-fields');
        const existingVariantId = variantDiv.data('existing-variant-id');

        if (existingVariantId) {
            // This is an existing variant - archive it
            $('<input>').attr({
                type: 'hidden',
                name: 'archived_variant_ids[]',
                value: existingVariantId
            }).appendTo('form');
        }

        variantDiv.remove();
        updateMainFieldsVisibility();
        showContainer();
        updateVariantNumbers();
    });

    addVariantBtn.addEventListener('click', createVariantFields);
});

// Called from the markup of the page.
Object.assign(window, { removeMainImage, removeGalleryImage, removeNewGalleryImage });
