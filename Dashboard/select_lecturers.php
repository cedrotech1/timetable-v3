<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Select Lecturers - Frontend Pagination & Search</title>
<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
  table {
    font-size: 0.9rem;
  }
  .lecturer-card-container {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 0.75rem;
  }
  .lecturer-card {
    min-width: 180px;
    max-width: 220px;
    padding: 0.5rem 0.75rem;
    font-size: 0.9rem;
    position: relative;
    box-shadow: 0 .125rem .25rem rgba(0,0,0,.075);
    border-radius: 0.25rem;
    background-color: #fff;
  }
  .lecturer-card h5 {
    margin: 0;
    font-size: 1rem;
    font-weight: 600;
  }
  .lecturer-card p {
    margin: 0;
    font-size: 0.85rem;
    color: #555;
  }
  .lecturer-remove-btn {
    position: absolute;
    top: 6px;
    right: 8px;
    background: #dc3545;
    border: none;
    border-radius: 50%;
    color: white;
    width: 24px;
    height: 24px;
    font-weight: bold;
    line-height: 1;
    cursor: pointer;
    padding: 0;
  }
  .lecturer-action-btn {
    margin-right: 5px;
    font-size: 0.85rem;
    padding: 4px 8px;
    user-select: none;
    min-width: 110px;
  }
  .lecturer-selected-btn {
    opacity: 0.65;
    pointer-events: none;
  }
  #searchInput {
    max-width: 350px;
    margin-bottom: 1rem;
  }
  #pagination {
    margin-top: 1rem;
  }
  #pagination button {
    margin: 0 2px;
  }
</style>
</head>
<body>

<div class="container mt-4">
  <h2>Select Module Leader & Lecturers</h2>

  <input
    type="search"
    id="searchInput"
    class="form-control"
    placeholder="Search lecturers by name or email..."
    aria-label="Search lecturers"
  />

  <table class="table table-striped table-bordered align-middle mt-2">
    <thead class="table-light">
      <tr>
        <th>Name</th>
        <th>Email</th>
        <th>Phone</th>
        <th style="min-width: 240px;">Actions</th>
      </tr>
    </thead>
    <tbody id="lecturerTable"></tbody>
  </table>

  <div id="pagination" class="d-flex justify-content-center"></div>

  <h4 class="mt-4">Module Leader</h4>
  <div id="leaderCard" class="lecturer-card-container"></div>

  <h4 class="mt-4">Other Lecturers</h4>
  <div id="otherCards" class="lecturer-card-container"></div>
</div>

<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
  const apiUrl = './get_lecturers.php';
  let allLecturers = []; // will hold all fetched lecturers
  let filteredLecturers = []; // lecturers filtered by search
  const rowsPerPage = 5; // number of rows per page
  let currentPage = 1;
  let searchTerm = '';
  let selected = JSON.parse(localStorage.getItem('selectedLecturers')) || { leader: null, others: [] };

  // Fetch all lecturers once on page load
  async function fetchAllLecturers() {
    try {
      const res = await fetch(apiUrl);
      const json = await res.json();

      if (json.success) {
        allLecturers = json.data || [];
        filteredLecturers = allLecturers;
        currentPage = 1;
        renderTable();
        renderPagination();
        renderCards();
      } else {
        alert('Failed to load lecturers: ' + (json.message || 'Unknown error'));
      }
    } catch (e) {
      alert('Error loading lecturers: ' + e.message);
    }
  }

  // Filter lecturers based on search term
  function filterLecturers() {
    if (!searchTerm) {
      filteredLecturers = allLecturers;
    } else {
      const term = searchTerm.toLowerCase();
      filteredLecturers = allLecturers.filter(l =>
        l.names.toLowerCase().includes(term) ||
        l.email.toLowerCase().includes(term)
      );
    }
  }

  // Render table with current page of filteredLecturers
  function renderTable() {
    const tbody = document.getElementById('lecturerTable');
    tbody.innerHTML = '';

    filterLecturers();

    if (filteredLecturers.length === 0) {
      tbody.innerHTML = `<tr><td colspan="4" class="text-center">No lecturers found.</td></tr>`;
      renderPagination();
      return;
    }

    const start = (currentPage - 1) * rowsPerPage;
    const end = start + rowsPerPage;
    const pageLecturers = filteredLecturers.slice(start, end);

    pageLecturers.forEach(l => {
      const isLeader = selected.leader && selected.leader.id === l.id;
      const isOther = selected.others.some(o => o.id === l.id);
      const tr = document.createElement('tr');

      tr.innerHTML = `
        <td>${l.names}</td>
        <td>${l.email}</td>
        <td>${l.phone}</td>
        <td>
          <button type="button" class="btn btn-primary btn-sm lecturer-action-btn leader-btn ${isLeader ? 'lecturer-selected-btn' : ''}" ${isLeader ? 'disabled' : ''} title="Select as Module Leader">Module Leader</button>
          <button type="button" class="btn btn-success btn-sm lecturer-action-btn lecturer-btn ${isLeader || isOther ? 'lecturer-selected-btn' : ''}" ${isLeader || isOther ? 'disabled' : ''} title="Add as Lecturer">Add Lecturer</button>
        </td>
      `;

      tr.querySelector('.leader-btn').addEventListener('click', () => {
        selected.leader = l;
        selected.others = selected.others.filter(o => o.id !== l.id);
        saveSelection();
        renderCards();
        renderTable();
      });

      tr.querySelector('.lecturer-btn').addEventListener('click', () => {
        if (!(selected.leader && selected.leader.id === l.id) && !selected.others.some(o => o.id === l.id)) {
          selected.others.push(l);
          saveSelection();
          renderCards();
          renderTable();
        }
      });

      tbody.appendChild(tr);
    });

    renderPagination();
  }

  // Render pagination buttons for filtered lecturers
  function renderPagination() {
    const paginationDiv = document.getElementById('pagination');
    paginationDiv.innerHTML = '';

    const totalPages = Math.ceil(filteredLecturers.length / rowsPerPage);
    if (totalPages <= 1) return;

    const prevBtn = document.createElement('button');
    prevBtn.className = 'btn btn-outline-primary btn-sm';
    prevBtn.textContent = 'Previous';
    prevBtn.disabled = currentPage <= 1;
    prevBtn.addEventListener('click', () => {
      if (currentPage > 1) {
        currentPage--;
        renderTable();
      }
    });
    paginationDiv.appendChild(prevBtn);

    let startPage = Math.max(1, currentPage - 2);
    let endPage = Math.min(totalPages, startPage + 4);
    if (endPage - startPage < 4) {
      startPage = Math.max(1, endPage - 4);
    }

    for (let p = startPage; p <= endPage; p++) {
      const btn = document.createElement('button');
      btn.className = 'btn btn-outline-primary btn-sm mx-1';
      btn.textContent = p;
      if (p === currentPage) btn.classList.add('active');
      btn.addEventListener('click', () => {
        currentPage = p;
        renderTable();
      });
      paginationDiv.appendChild(btn);
    }

    const nextBtn = document.createElement('button');
    nextBtn.className = 'btn btn-outline-primary btn-sm';
    nextBtn.textContent = 'Next';
    nextBtn.disabled = currentPage >= totalPages;
    nextBtn.addEventListener('click', () => {
      if (currentPage < totalPages) {
        currentPage++;
        renderTable();
      }
    });
    paginationDiv.appendChild(nextBtn);
  }

  // Render selected leader and other lecturers cards
  function renderCards() {
    const leaderContainer = document.getElementById('leaderCard');
    leaderContainer.innerHTML = '';
    if (selected.leader) {
      const card = document.createElement('div');
      card.className = 'lecturer-card';
      card.innerHTML = `
        <h5>${selected.leader.names}</h5>
        <p>${selected.leader.email}</p>
        <button type="button" class="lecturer-remove-btn" aria-label="Remove leader">×</button>
      `;
      card.querySelector('.lecturer-remove-btn').addEventListener('click', () => {
        selected.leader = null;
        saveSelection();
        renderCards();
        renderTable();
      });
      leaderContainer.appendChild(card);
    }

    const otherContainer = document.getElementById('otherCards');
    otherContainer.innerHTML = '';
    selected.others.forEach(l => {
      const card = document.createElement('div');
      card.className = 'lecturer-card';
      card.innerHTML = `
        <h5>${l.names}</h5>
        <p>${l.email}</p>
        <button type="button" class="lecturer-remove-btn" aria-label="Remove lecturer">×</button>
      `;
      card.querySelector('.lecturer-remove-btn').addEventListener('click', () => {
        selected.others = selected.others.filter(o => o.id !== l.id);
        saveSelection();
        renderCards();
        renderTable();
      });
      otherContainer.appendChild(card);
    });
  }

  function saveSelection() {
    localStorage.setItem('selectedLecturers', JSON.stringify(selected));
  }

  function debounce(fn, delay) {
    let timeoutId;
    return (...args) => {
      clearTimeout(timeoutId);
      timeoutId = setTimeout(() => fn(...args), delay);
    };
  }

  document.getElementById('searchInput').addEventListener('input', debounce(e => {
    searchTerm = e.target.value.trim();
    currentPage = 1;
    renderTable();
  }, 300));

  // Initial fetch
  fetchAllLecturers();
</script>


</body>
</html>
