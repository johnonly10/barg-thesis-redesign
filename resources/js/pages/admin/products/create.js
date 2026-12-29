let hasVariants = false;

const forms = document.querySelectorAll('form');
forms.forEach(form => {
    form.addEventListener('submit', function(e) {
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML =
                '<div class="loading-spinner me-2"></div>Processing...';
            submitBtn.disabled = true;
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 5000);
        }
    });
});

// Function to validate required fields and enable/disable submit button
function validateForm() {
    const productName = document.getElementById('product-name').value.trim();
    const category = document.getElementById('category-select').value;
    // const sex = document.getElementById('sex-select').value;
    const mainImage = document.getElementById('myFile').files.length > 0;
    const reorderQuantity = document.getElementById('reorder_quantity').value;
    // const outofstockQuantity = document.getElementById('outofstock_quantity').value;

    // let isValid = productName && category && sex && mainImage && reorderQuantity && outofstockQuantity;
    let isValid = productName && category && mainImage && reorderQuantity;

    // If no variants, check price and quantity
    if (!hasVariants) {
        const price = document.getElementById('product-price').value.trim();
        const quantity = document.getElementById('product-quantity').value.trim();
        isValid = isValid && price && quantity;
    } else {
        // If has variants, check all variant fields
        const variants = document.querySelectorAll('.variant-fields');
        let allVariantsValid = variants.length > 0;

        variants.forEach(variant => {
            const variantName = variant.querySelector('input[name="variant_name[]"]').value.trim();
            const variantPrice = variant.querySelector('input[name="variant_price[]"]').value.trim();
            const variantQuantity = variant.querySelector('input[name="variant_quantity[]"]').value.trim();

            if (!variantName || !variantPrice || !variantQuantity) {
                allVariantsValid = false;
            }
        });

        isValid = isValid && allVariantsValid;
    }

    document.getElementById('submit-btn').disabled = !isValid;
}

// Function to update required indicators based on variant status
function updateRequiredIndicators() {
    const priceRequired = document.querySelector('.price-required');
    const quantityRequired = document.querySelector('.quantity-required');

    if (hasVariants) {
        priceRequired.style.display = 'none';
        quantityRequired.style.display = 'none';
    } else {
        priceRequired.style.display = 'inline';
        quantityRequired.style.display = 'inline';
    }
}

$(function() {
    // Add event listeners to all form fields for validation
    // $('#product-name, #category-select, #sex-select, #reorder_quantity, #outofstock_quantity, #product-price, #product-quantity')
    //     .on('input change', validateForm);
    $('#product-name, #category-select, #reorder_quantity, #outofstock_quantity, #product-price, #product-quantity')
        .on('input change', validateForm);

    $("#myFile").on("change", function(e) {
        const [file] = this.files;
        if (file) {
            $("#imgpreview img").attr('src', URL.createObjectURL(file));
            $("#imgpreview").show();
            $("#imgpreview .remove-upload").show();
        }
        validateForm();
    });

    $("#gFile").on("change", function(e) {
        const maxImages = 5;
        const existingImages = $('.gitems').length;
        const newFiles = this.files;
        const totalImages = existingImages + newFiles.length;

        if (totalImages > maxImages) {
            alert(
                `You can only upload a maximum of ${maxImages} images. You already have ${existingImages} images and trying to add ${newFiles.length} more.`
            );
            this.value = '';
            return;
        }

        $("#galUpload").removeClass('up-load');
        let imgCount = 0;

        $.each(newFiles, function(key, val) {
            if (val.size > 5 * 1024 * 1024) { // 5MB check
                alert(`File ${val.name} exceeds 5MB limit!`);
                return false;
            }

            imgCount++;
            const fileName = val.name;
            $('#galUpload').before(`
                <div class="item gitems">
                    <img src="${URL.createObjectURL(val)}" class="effect8" alt="Gallery Image" style="width: 100px; height: 100px; object-fit: cover;" />
                    <p class="file-name-overlay">${fileName}</p>
                    <button type="button" class="remove-upload" onclick="removeGalleryImage(this)">Remove</button>
                </div>
            `);
        });

        if (totalImages >= maxImages) {
            $('#galUpload').hide();
        } else {
            $('#galUpload').show();
        }
    });

    $("input[name='name']").on("input", function() {
        $("input[name='slug']").val(StringToSlug($(this).val()));
    });

    // Initial validation
    validateForm();
});

function removeUpload(previewId, inputId) {
    $('#' + previewId).hide();
    $('#' + previewId + ' img').attr('src', '');
    $('#' + previewId + ' p.file-name-overlay').remove();
    $('#' + previewId + ' button').off();
    $('#' + previewId + ' button').css('display', 'none');
    $('#' + inputId).val('');
    validateForm();
}

function removeGalleryImage(button) {
    const galleryItem = $(button).closest('.gitems');
    galleryItem.remove();

    // Show upload button if we're below the limit
    if ($('.gitems').length < 5) {
        $('#galUpload').show();
    }
}

$(document).ready(function() {
    const addVariantBtn = document.getElementById('add-variant-btn');
    const boxFields = document.getElementById('container-box');
    const mainFields = document.querySelector('.main-fields');
    const variantsContainer = document.getElementById('variant-fields-container');

    function createVariantFields() {
        const selectedAttributeId = $("#product-select").val();
        const selectedAttributeName = $("#product-select option:selected").text();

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
            validateForm();
        });

        const variantInputs = variantDiv.querySelectorAll(
            'input[name="variant_name[]"], input[name="variant_price[]"], input[name="variant_quantity[]"]'
        );
        variantInputs.forEach(input => {
            input.addEventListener('input', validateForm);
        });

        hasVariants = true;
        updateMainFieldsVisibility();
        updateRequiredIndicators();
        showContainer();
        validateForm();
    }

    function updateVariantNumbers() {
        const variants = variantsContainer.querySelectorAll('.variant-fields');
        variants.forEach((variant, index) => {
            const variantHeader = variant.querySelector('.variant-header h3');
            variantHeader.textContent = `Variant ${index + 1}`;
            variant.setAttribute('data-variant-index', index + 1);
            const removeBtn = variant.querySelector('.remove-variant-btn');
            removeBtn.setAttribute('data-variant-index', index + 1);
        });
    }

    function showContainer() {
        if (variantsContainer.children.length > 0) {
            boxFields.style.display = 'block';
        } else {
            boxFields.style.display = 'none';
            hasVariants = false;
            updateRequiredIndicators();
        }
    }

    function updateMainFieldsVisibility() {
        if (variantsContainer.children.length > 0) {
            mainFields.style.display = 'none';
        } else {
            mainFields.style.display = 'block';
        }
    }

    addVariantBtn.addEventListener('click', createVariantFields);
});

function StringToSlug(Text) {
    return Text.toLowerCase()
        .replace(/[^\w ]+/g, "")
        .replace(/ +/g, "-");
}

// Called from the markup of the page.
Object.assign(window, { removeUpload, removeGalleryImage });
