document.addEventListener('DOMContentLoaded', function() {
  const tabLinks = document.querySelectorAll('.sidebar a[data-tab]');
  const tabContents = document.querySelectorAll('.tab-content');

  function hideAllTabs() {
      tabContents.forEach(tab => tab.style.display = 'none');
      tabLinks.forEach(link => link.classList.remove('active'));
  }

  function showTab(tabId) {
      document.getElementById(tabId).style.display = 'block';
  }

  tabLinks.forEach(link => {
      link.addEventListener('click', function(e) {
          e.preventDefault();
          const tabId = this.getAttribute('data-tab');
          hideAllTabs();
          showTab(tabId);
          this.classList.add('active');
      });
  });

  if (tabLinks.length > 0) {
      const defaultTab = tabLinks[0].getAttribute('data-tab');
      showTab(defaultTab);
      tabLinks[0].classList.add('active');
  }
});

function handleFormError(error) {
    // Show error message to user
    const errorMessage = error.message || 'An error occurred';
    alert(errorMessage);
    
    // Log error for debugging
    console.error('Form error:', error);
}


// ---------- Product Create Modal ----------
const productCreateBtn = document.getElementById('product-create-btn');
const productCreateModal = document.getElementById('product-create-modal');
const closeProductCreateBtn = document.getElementById('close-product-create');
const productCreateOverlay = document.getElementById('product-create-overlay');

function openProductCreate() {
    productCreateModal.classList.add('show');
    productCreateOverlay.classList.add('active');
}

function closeProductCreate() {
    productCreateModal.classList.remove('show');
    productCreateOverlay.classList.remove('active');
}

if (productCreateBtn) {
    productCreateBtn.addEventListener('click', (e) => {
        e.preventDefault();
        openProductCreate();
    });
}

if (closeProductCreateBtn) {
    closeProductCreateBtn.addEventListener('click', closeProductCreate);
}

if (productCreateOverlay) {
    productCreateOverlay.addEventListener('click', (e) => {
        if (e.target === productCreateOverlay) closeProductCreate();
    });
}

// ---------- Product Edit Modal ----------
const productEditBtns = document.querySelectorAll('.product-card .edit-btn');
const productEditModal = document.getElementById('product-edit-modal');
const closeProductEditBtn = document.getElementById('close-product-edit');
const productEditOverlay = document.getElementById('product-edit-overlay');

function closeProductEdit() {
    productEditModal.classList.remove('show');
    productEditOverlay.classList.remove('active');
}

// Event Listener for Edit button
productEditBtns.forEach(btn => {
    btn.addEventListener('click', (e) => {
        e.preventDefault();
        const productId = btn.dataset.productId;

        // Check if productId is valid
        if (!productId) {
            console.error('Product ID is missing or undefined.');
            return;
        }
        console.log('Fetching details for product ID:', productId);

        // Fetch product details
        fetch(`inc/getProductDetails.php?product_id=${productId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Server responded with status: ${response.status}`); // Server error
                }
                return response.json();
            })
            .then(data => {
                if (data.error) {
                    console.error('Error fetching product details:', data.error); 
                    return;
                }
                //  check data is valid
                console.log('Received product data:', data);

                // Fill in the form fields with the fetched data from DB
                document.getElementById('edit-product-id').value = data.product_id;
                document.getElementById('edit-product-brand').value = data.brand;
                document.getElementById('edit-product-model').value = data.model;
                document.getElementById('edit-product-price').value = data.price;
                document.getElementById('edit-product-image-url').value = data.image_url; // Set the current image URL in the hidden field
                
                // Display current image preview of product
                const imagePreview = document.getElementById('current-image-preview');
                if (imagePreview) {
                    imagePreview.innerHTML = `<img src="${data.image_url}" alt="${data.model}" style="max-width: 100px; max-height: 100px;"><p>Current image: ${data.image_url}</p>`;
                }
                // Reset file input to allow re-uploading the same file
                const fileInput = document.getElementById('edit-product-image');
                if (fileInput) {
                    fileInput.value = '';
                }
                
                // Fill in the specs, colour, and capacity fields from DB
                document.getElementById('edit-product-specs').value = JSON.stringify(data.specs, null, 2);
                document.getElementById('edit-product-colour').value = JSON.stringify(data.colour, null, 2);
                document.getElementById('edit-product-capacity').value = JSON.stringify(data.capacity, null, 2);

                // Show modal
                productEditModal.classList.add('show');
                productEditOverlay.classList.add('active');
            })
            .catch(error => {
                console.error('Error fetching product details:', error);
                alert('Error fetching product details: ' + error.message);
            });
    });
});

if (closeProductEditBtn) {
    closeProductEditBtn.addEventListener('click', closeProductEdit);
}

if (productEditOverlay) {
    productEditOverlay.addEventListener('click', (e) => {
        if (e.target === productEditOverlay) closeProductEdit();
    });
}

// ---------- Product Delete Modal ----------
const productDeleteBtns = document.querySelectorAll('.product-card .delete-btn');
const productDeleteModal = document.getElementById('product-delete-modal');
const closeProductDeleteBtn = document.getElementById('close-product-delete');
const productDeleteOverlay = document.getElementById('product-delete-overlay');

function openProductDelete() {
    productDeleteModal.classList.add('show');
    productDeleteOverlay.classList.add('active');
}

function closeProductDelete() {
    productDeleteModal.classList.remove('show');
    productDeleteOverlay.classList.remove('active');
}

productDeleteBtns.forEach(btn => {
    btn.addEventListener('click', (e) => {
        e.preventDefault();
        const productId = btn.dataset.productId;

        if (!productId) {
            console.error('Product ID is missing or undefined.');
            return;
        }

        // Confirm deletion
        const confirmDelete = confirm('Are you sure you want to delete this product?');
        if (!confirmDelete) return;

        // Create form data
        const formData = new FormData();
        formData.append('action', 'delete_product');
        formData.append('product_id', productId);

        // Send delete request
        fetch(`inc/productDeleteForm.php`, {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Product deleted successfully.');
                    // Remove the product card from the DOM
                    btn.closest('.product-card').remove();
                } else {
                    alert('Failed to delete product: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error deleting product:', error);
                alert('An error occurred while deleting the product.');
            });
    });
});

if (closeProductDeleteBtn) {
    closeProductDeleteBtn.addEventListener('click', closeProductDelete);
}

if (productDeleteOverlay) {
    productDeleteOverlay.addEventListener('click', (e) => {
        if (e.target === productDeleteOverlay) closeProductDelete();
    });
}

// ---------- User Create Modal ----------
const userCreateBtn = document.getElementById('user-create-btn');
const userCreateModal = document.getElementById('user-create-modal');
const closeUserCreateBtn = document.getElementById('close-user-create');
const userCreateOverlay = document.getElementById('user-create-overlay');

function openUserCreate() {
    userCreateModal.classList.add('show');
    userCreateOverlay.classList.add('active');
}

function closeUserCreate() {
    userCreateModal.classList.remove('show');
    userCreateOverlay.classList.remove('active');
}

if (userCreateBtn) {
    userCreateBtn.addEventListener('click', (e) => {
        e.preventDefault();
        openUserCreate();
    });
}

if (closeUserCreateBtn) {
    closeUserCreateBtn.addEventListener('click', closeUserCreate);
}

if (userCreateOverlay) {
    userCreateOverlay.addEventListener('click', (e) => {
        if (e.target === userCreateOverlay) closeUserCreate();
    });
}

const cancelProductDeleteBtn = document.getElementById('cancel-product-delete');
if (cancelProductDeleteBtn) {
    cancelProductDeleteBtn.addEventListener('click', (e) => {
        e.preventDefault();
        closeProductDelete();
    });
}

// ---------- User Edit Modal ----------
const userEditBtns = document.querySelectorAll('.users-table .edit-btn');
const userEditModal = document.getElementById('user-edit-modal');
const closeUserEditBtn = document.getElementById('close-user-edit');
const userEditOverlay = document.getElementById('user-edit-overlay');
const usersTable = document.querySelector('.users-table tbody');

// Close User Edit modal
if (closeUserEditBtn) {
    closeUserEditBtn.addEventListener('click', closeUserEdit);
}

if (userEditOverlay) {
    userEditOverlay.addEventListener('click', (e) => {
        if (e.target === userEditOverlay) closeUserEdit();
    });
}

function closeUserEdit() {
    const userEditModal = document.getElementById('user-edit-modal');
    const userEditOverlay = document.getElementById('user-edit-overlay');
    if (userEditModal) userEditModal.classList.remove('show');
    if (userEditOverlay) userEditOverlay.classList.remove('active');
}

if (closeUserDeleteBtn) {
    closeUserDeleteBtn.addEventListener('click', closeUserDelete);
}

if (userDeleteOverlay) {
    userDeleteOverlay.addEventListener('click', (e) => {
        if (e.target === userDeleteOverlay) closeUserDelete();
    });
}

const cancelUserDeleteBtn = document.getElementById('cancel-user-delete');
if (cancelUserDeleteBtn) {
    cancelUserDeleteBtn.addEventListener('click', (e) => {
        e.preventDefault();
        closeUserDelete();
    });
}


