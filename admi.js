  // 1. CONFIGURATION DE BASE
  const API_BASE_PATH = 'api/';
  const productsPerPage = 10;

  // 2. DONNÉES PRÉDÉFINIES
  const STANDARD_SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', '36', '38', '40', '42', '44', '46'];
  const STANDARD_COLORS = [
    { name: 'Noir', code: '#000000' },
    { name: 'Blanc', code: '#FFFFFF' },
    { name: 'Rouge', code: '#FF0000' },
    { name: 'Bleu', code: '#0000FF' },
    { name: 'Vert', code: '#008000' },
    { name: 'Jaune', code: '#FFFF00' },
    { name: 'Rose', code: '#FFC0CB' },
    { name: 'Gris', code: '#808080' },
    { name: 'Marron', code: '#A52A2A' },
    { name: 'Beige', code: '#F5F5DC' }
  ];

  // 3. ÉTAT DE L'APPLICATION
  let allProducts = [];
  let currentPage = 1;
  let currentDeleteId = null;
  let selectedSizes = [];
  let selectedColors = [];

  // 4. INITIALISATION
  document.addEventListener('DOMContentLoaded', function() {
    addHiddenFields();
    setupSizeAndColorSelectors();
    setupAllEventListeners();
    loadInitialData();
  });

  // 5. FONCTIONS D'INITIALISATION
  function addHiddenFields() {
    const forms = [
      document.getElementById('add-product-form'),
      document.getElementById('edit-product-form')
    ];
    
    forms.forEach(form => {
      if(form) {
        form.innerHTML += '<input type="hidden" name="sizes">';
        form.innerHTML += '<input type="hidden" name="colors">';
      }
    });
  }

  function setupSizeAndColorSelectors() {
    // Remplissage des tailles standards
    const sizesContainer = document.getElementById('standard-sizes');
    sizesContainer.innerHTML = STANDARD_SIZES.map(size => 
      `<div class="multi-select-option">${size}</div>`
    ).join('');

    // Remplissage des couleurs standards
    const colorsContainer = document.getElementById('standard-colors');
    colorsContainer.innerHTML = STANDARD_COLORS.map(color => 
      `<div class="color-option" title="${color.name}" style="background-color:${color.code}"></div>`
    ).join('');

    // Gestion des événements
    document.querySelectorAll('#standard-sizes .multi-select-option').forEach(option => {
      option.addEventListener('click', () => handleSizeSelection(option.textContent));
    });

    document.querySelectorAll('#standard-colors .color-option').forEach(option => {
      option.addEventListener('click', () => handleColorSelection(option));
    });
  }

  // 6. FONCTIONS DE GESTION DES DONNÉES
  async function fetchCategories() {
    try {
      const res = await fetch(`${API_BASE_PATH}categories.php`);
      const categories = await res.json();
      
      const selects = [
        document.getElementById('category'),
        document.getElementById('edit-category'),
        document.getElementById('filter-category')
      ];
      
      selects.forEach(select => {
        select.innerHTML = select.id === 'filter-category' 
          ? '<option value="all">Toutes catégories</option>' 
          : '';
          
        categories.forEach(cat => {
          select.innerHTML += `<option value="${cat.id}">${cat.name}</option>`;
        });
      });
      
    } catch (error) {
      console.error('Erreur de chargement des catégories:', error);
    }
  }

  async function loadProducts() {
    try {
      const res = await fetch(`${API_BASE_PATH}products.php`);
      if (!res.ok) throw new Error(`HTTP error! status: ${res.status}`);
      
      const data = await res.json();
      
      // Conversion des types de données
      allProducts = data.map(product => ({
        ...product,
        price: parseFloat(product.price),
        stock: parseInt(product.stock),
        promotion: product.promotion === "1",
        new: product.new === "1",
        category_id: parseInt(product.category_id)
      }));

      updateStats();
      renderProducts();
      
    } catch (error) {
      console.error('Erreur de chargement:', error);
      allProducts = [];
      updateStats();
      renderProducts();
    }
  }

  function updateStats() {
    const totalProducts = allProducts.length;
    const promoProducts = allProducts.filter(p => p.promotion).length;
    const newProducts = allProducts.filter(p => p.new).length;
    const uniqueCategories = new Set(allProducts.map(p => p.category_id)).size;

    document.getElementById('total-products').textContent = totalProducts;
    document.getElementById('promo-products').textContent = promoProducts;
    document.getElementById('new-products').textContent = newProducts;
    document.getElementById('total-categories').textContent = uniqueCategories;
  }

  // 7. FONCTIONS D'AFFICHAGE
  function renderProducts() {
    const filtered = filteredProducts();
    const startIndex = (currentPage - 1) * productsPerPage;
    const paginated = filtered.slice(startIndex, startIndex + productsPerPage);

    document.getElementById('products-list').innerHTML = paginated.map(product => `
      <tr class="hover:bg-gray-50">
        <td class="px-6 py-4">
          <div class="flex items-center">
            ${product.images?.length > 0 
              ? `<img src="${product.images[0]}" class="w-10 h-10 rounded-md mr-3">` 
              : '<div class="w-10 h-10 bg-gray-200 rounded-md mr-3"></div>'}
            <div>${product.name}</div>
          </div>
        </td>
        <td class="px-6 py-4">${product.price.toFixed(2)} DZD</td>
        <td class="px-6 py-4">${product.category_name}</td>
        <td class="px-6 py-4">${product.stock}</td>
        <td class="px-6 py-4">
          ${product.promotion ? '<span class="badge badge-warning">Promo</span>' : ''}
          ${product.new ? '<span class="badge badge-info">Nouveau</span>' : ''}
        </td>
        <td class="px-6 py-4 text-right">
          <button class="edit-btn btn bg-blue-100 text-blue-700 px-3 py-1 rounded mr-2" 
                  data-id="${product.id}">
            <i class="fas fa-edit"></i>
          </button>
          <button class="delete-btn btn bg-red-100 text-red-700 px-3 py-1 rounded" 
                  data-id="${product.id}">
            <i class="fas fa-trash"></i>
          </button>
        </td>
      </tr>
    `).join('');

    // Ajout des gestionnaires d'événements
    document.querySelectorAll('.edit-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const product = allProducts.find(p => p.id == btn.dataset.id);
        if (product) openEditModal(product);
      });
    });

    document.querySelectorAll('.delete-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        currentDeleteId = btn.dataset.id;
        document.getElementById('delete-modal').classList.remove('hidden');
      });
    });

    updatePagination(filtered.length);
  }

  // 8. FONCTIONS DE GESTION DES FORMULAIRES
  async function submitProductForm(method) {
    const form = method === 'POST' 
      ? document.getElementById('add-product-form') 
      : document.getElementById('edit-product-form');

    const formData = {
      name: form.name.value,
      description: form.description.value,
      price: parseFloat(form.price.value),
      category_id: parseInt(form.category.value),
      stock: parseInt(form.stock.value),
      promotion: form.promotion.checked ? 1 : 0,
      new: form.new.checked ? 1 : 0,
      images: form.images.value.split(',').map(s => s.trim()),
      sizes: selectedSizes,
      colors: selectedColors.map(c => c.name)
    };

    if (method === 'PUT') formData.id = parseInt(form.id.value);

    try {
      const res = await fetch(`${API_BASE_PATH}products.php`, {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(formData)
      });

      if (res.ok) {
        await loadProducts();
        form.reset();
        document.getElementById('add-product-container').classList.add('hidden');
        document.getElementById('edit-modal').classList.add('hidden');
      } else {
        throw new Error(await res.text());
      }
    } catch (error) {
      alert('Erreur: ' + error.message);
      console.error(error);
    }
  }

  // 9. FONCTIONS UTILITAIRES
  function filteredProducts() {
    const searchTerm = document.getElementById('search-products').value.toLowerCase();
    const categoryFilter = document.getElementById('filter-category').value;

    return allProducts.filter(product => {
      const matchesSearch = product.name.toLowerCase().includes(searchTerm);
      const matchesCategory = categoryFilter === 'all' || product.category_id == categoryFilter;
      return matchesSearch && matchesCategory;
    });
  }

  function updatePagination(totalItems) {
    const totalPages = Math.ceil(totalItems / productsPerPage);
    document.getElementById('prev-page').disabled = currentPage === 1;
    document.getElementById('next-page').disabled = currentPage === totalPages;
    
    document.getElementById('table-info').textContent = 
      `Affichage de ${Math.min((currentPage - 1) * productsPerPage + 1, totalItems)} à ` +
      `${Math.min(currentPage * productsPerPage, totalItems)} sur ${totalItems}`;
  }

  // 10. GESTION DES MODALES
  function openEditModal(product) {
    document.getElementById('edit-id').value = product.id;
    document.getElementById('edit-name').value = product.name;
    document.getElementById('edit-price').value = product.price.toFixed(2);
    document.getElementById('edit-description').value = product.description;
    document.getElementById('edit-category').value = product.category_id;
    document.getElementById('edit-stock').value = product.stock;
    document.getElementById('edit-promotion').checked = product.promotion;
    document.getElementById('edit-new').checked = product.new;
    document.getElementById('edit-images').value = product.images?.join(', ') || '';

    selectedSizes = [...product.sizes];
    selectedColors = product.colors.map(color => 
      STANDARD_COLORS.find(c => c.name === color) || { name: color, code: '#CCCCCC' }
    );

    updateSizeTags();
    updateColorTags();
    document.getElementById('edit-modal').classList.remove('hidden');
  }

  // 11. GESTION DES TAILLES ET COULEURS
function handleSizeSelection(size) {
  if (!selectedSizes.includes(size)) {
    selectedSizes.push(size);
    updateSizeTags();
  }
}

function handleColorSelection(colorElement) {
  const colorName = colorElement.title;
  const colorCode = colorElement.style.backgroundColor;
  
  if (!selectedColors.some(c => c.name === colorName)) {
    selectedColors.push({ name: colorName, code: colorCode });
    updateColorTags();
  }
}

function updateSizeTags() {
  const container = document.getElementById('size-tags');
  container.innerHTML = selectedSizes.map(size => `
    <div class="multi-select-tag">
      ${size}
      <span class="multi-select-tag-remove" data-size="${size}">
        <i class="fas fa-times"></i>
      </span>
    </div>
  `).join('');

  // Mise à jour du champ caché
  document.querySelector('#add-product-form input[name="sizes"]').value = selectedSizes.join(',');
  
  // Gestion de la suppression
  document.querySelectorAll('.multi-select-tag-remove').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      selectedSizes = selectedSizes.filter(s => s !== btn.dataset.size);
      updateSizeTags();
    });
  });
}

function updateColorTags() {
  const container = document.getElementById('color-tags');
  container.innerHTML = selectedColors.map(color => `
    <div class="multi-select-tag">
      <div class="color-option" style="background-color:${color.code}"></div>
      ${color.name}
      <span class="multi-select-tag-remove" data-color="${color.name}">
        <i class="fas fa-times"></i>
      </span>
    </div>
  `).join('');

  // Mise à jour du champ caché
  document.querySelector('#add-product-form input[name="colors"]').value = 
    selectedColors.map(c => c.name).join(',');
  
  // Gestion de la suppression
  document.querySelectorAll('.multi-select-tag-remove').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      selectedColors = selectedColors.filter(c => c.name !== btn.dataset.color);
      updateColorTags();
    });
  });
}

// 12. GESTION DES ÉVÉNEMENTS
function setupAllEventListeners() {
  // Menu mobile
  document.getElementById('sidebar-toggle').addEventListener('click', () => {
    document.getElementById('sidebar').classList.remove('-translate-x-full');
  });
  
  document.getElementById('sidebar-close').addEventListener('click', () => {
    document.getElementById('sidebar').classList.add('-translate-x-full');
  });

  // Formulaire d'ajout
  document.getElementById('add-product-btn').addEventListener('click', () => {
    document.getElementById('add-product-container').classList.toggle('hidden');
    resetFormSelections();
  });

  document.getElementById('cancel-add-product').addEventListener('click', () => {
    document.getElementById('add-product-container').classList.add('hidden');
    resetFormSelections();
  });

  // Recherche et filtres
  document.getElementById('search-products').addEventListener('input', () => {
    currentPage = 1;
    renderProducts();
  });

  document.getElementById('filter-category').addEventListener('change', () => {
    currentPage = 1;
    renderProducts();
  });

  // Pagination
  document.getElementById('prev-page').addEventListener('click', () => {
    if (currentPage > 1) {
      currentPage--;
      renderProducts();
    }
  });

  document.getElementById('next-page').addEventListener('click', () => {
    const totalPages = Math.ceil(filteredProducts().length / productsPerPage);
    if (currentPage < totalPages) {
      currentPage++;
      renderProducts();
    }
  });

  // Modales
  document.getElementById('close-edit-modal').addEventListener('click', () => {
    document.getElementById('edit-modal').classList.add('hidden');
  });

  document.getElementById('close-delete-modal').addEventListener('click', () => {
    document.getElementById('delete-modal').classList.add('hidden');
  });

  document.getElementById('cancel-delete').addEventListener('click', () => {
    document.getElementById('delete-modal').classList.add('hidden');
  });

  document.getElementById('confirm-delete').addEventListener('click', deleteProduct);
}

// 13. FONCTIONS UTILITAIRES MANQUANTES
function resetFormSelections() {
  selectedSizes = [];
  selectedColors = [];
  updateSizeTags();
  updateColorTags();
}

function resetForms() {
  document.getElementById('add-product-form').reset();
  document.getElementById('edit-product-form').reset();
  resetFormSelections();
}

// 14. FONCTION DE SUPPRESSION
async function deleteProduct() {
  if (!currentDeleteId) return;

  try {
    const res = await fetch(`${API_BASE_PATH}products.php?id=${currentDeleteId}`, {
      method: 'DELETE'
    });

    if (res.ok) {
      await loadProducts();
      document.getElementById('delete-modal').classList.add('hidden');
    } else {
      throw new Error(await res.text());
    }
  } catch (error) {
    alert('Erreur de suppression: ' + error.message);
  } finally {
    currentDeleteId = null;
  }
}

// 15. FERMETURE DES DROPDOWNS
document.addEventListener('click', (e) => {
  if (!e.target.closest('.multi-select-container')) {
    document.querySelectorAll('.multi-select-dropdown').forEach(dropdown => {
      dropdown.classList.remove('show');
    });
  }
});

// Initialisation finale
function loadInitialData() {
  fetchCategories();
  loadProducts();
}
