let currentPage = 1;
let currentFilters = {};
let currentPerPage = 10;

document.addEventListener("DOMContentLoaded", function () {
    checkAuth();
    setupEventListeners();
});

function setupEventListeners() {
    const createBtn = document.getElementById("createTransactionBtn");
    const searchBtn = document.getElementById("searchBtn");
    const searchInput = document.getElementById("searchInput");
    const form = document.getElementById("transactionForm");
    const closeBtn = document.querySelector(".close");
    const perPageSelect = document.getElementById("perPageSelect");

    if (createBtn) {
        createBtn.addEventListener("click", () => {
            openTransactionModal();
        });
    }

    if (searchBtn) {
        searchBtn.addEventListener("click", () => {
            performSearch();
        });
    }

    if (searchInput) {
        searchInput.addEventListener("keypress", (e) => {
            if (e.key === "Enter") {
                performSearch();
            }
        });
    }

    if (form) {
        form.addEventListener("submit", (e) => {
            e.preventDefault();
            saveTransaction();
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener("click", () => {
            closeModal();
        });
    }

    if (perPageSelect) {
        perPageSelect.addEventListener("change", function (e) {
            currentPerPage = parseInt(e.target.value);
            loadTransactions(1, currentFilters);
        });
    }

    window.addEventListener("click", (e) => {
        if (e.target.classList.contains("modal")) {
            closeModal();
        }
    });
}

function checkAuth() {
    const token = localStorage.getItem("authToken");

    if (!token) {
        window.location.href = "/index.html";
        return;
    }

    loadTransactions(1);
}

async function loadTransactions(page = 1, filters = {}) {
    try {
        const token = localStorage.getItem("authToken");

        if (!token) {
            showError("Token de autenticação não encontrado");
            return;
        }

        const queryParams = new URLSearchParams({
            page: page,
            per_page: currentPerPage,
            ...filters,
        });

        const url = `${API_BASE_URL}/transactions?${queryParams}`;

        const response = await fetch(url, {
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: "application/json",
            },
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const data = await response.json();

        if (data.success) {
            displayTransactions(data.data);
            displayPagination(data.pagination);
            currentPage = page;
            currentFilters = filters;
        } else {
            showError(
                "Erro ao carregar transações: " +
                    (data.message || "Erro desconhecido")
            );
        }
    } catch (error) {
        console.error("Erro ao carregar transações:", error);
        showError("Erro de conexão: " + error.message);
    }
}

function displayTransactions(transactions) {
    const tbody = document.getElementById("transactionsTableBody");

    if (!transactions || transactions.length === 0) {
        tbody.innerHTML =
            '<tr><td colspan="4" class="loading">Nenhuma transação encontrada</td></tr>';
        return;
    }

    let html = "";

    transactions.forEach((transaction) => {
        const statusClass = `status-${transaction.status}`;
        const statusText = getStatusLabel(transaction.status);
        const date = new Date(transaction.created_at);
        const formattedDate =
            date.toLocaleDateString("pt-BR") +
            " " +
            date.toLocaleTimeString("pt-BR", {
                hour: "2-digit",
                minute: "2-digit",
            });

        html += `
            <tr>
                <td>
                    <span class="transaction-amount">R$ ${parseFloat(
                        transaction.amount
                    ).toFixed(2)}</span>
                </td>
                <td>
                    <span class="status-badge ${statusClass}">${statusText}</span>
                </td>
                <td>
                    <span class="transaction-date">${formattedDate}</span>
                </td>
                <td>
                    <div class="transaction-actions" style="position: relative;">
                        <button class="three-dots" onclick="toggleDropdown(${
                            transaction.id
                        })">⋮</button>
                        <div class="dropdown-menu" id="dropdown-${
                            transaction.id
                        }">
                            <div class="dropdown-item" onclick="viewTransaction(${
                                transaction.id
                            })">Ver</div>
                            <div class="dropdown-item" onclick="editTransaction(${
                                transaction.id
                            })">Editar</div>
                            <div class="dropdown-item" onclick="deleteTransaction(${
                                transaction.id
                            })">Excluir</div>
                        </div>
                    </div>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
}

function displayPagination(pagination) {
    const container = document.getElementById("pagination");
    const { current_page, last_page, total, per_page } = pagination;

    if (last_page <= 1) {
        container.innerHTML = "";
        return;
    }

    const startItem = (current_page - 1) * per_page + 1;
    const endItem = Math.min(current_page * per_page, total);

    let paginationHTML = `
        <div class="pagination-container">
            <div class="pagination-info">${startItem}-${endItem} de ${total}</div>
            <div class="pagination-controls">
    `;

    if (current_page > 1) {
        paginationHTML += `<button onclick="loadTransactions(${
            current_page - 1
        }, currentFilters)" class="pagination-btn pagination-arrow">←</button>`;
    }

    let startPage = Math.max(1, current_page - 2);
    let endPage = Math.min(last_page, current_page + 2);

    if (endPage - startPage < 4) {
        if (startPage === 1) {
            endPage = Math.min(last_page, startPage + 4);
        } else if (endPage === last_page) {
            startPage = Math.max(1, endPage - 4);
        }
    }

    if (startPage > 1) {
        paginationHTML += `<button onclick="loadTransactions(1, currentFilters)" class="pagination-btn pagination-number">1</button>`;
        if (startPage > 2) {
            paginationHTML += `<span class="pagination-ellipsis">...</span>`;
        }
    }

    for (let i = startPage; i <= endPage; i++) {
        if (i === current_page) {
            paginationHTML += `<button class="pagination-btn pagination-number active" disabled>${i}</button>`;
        } else {
            paginationHTML += `<button onclick="loadTransactions(${i}, currentFilters)" class="pagination-btn pagination-number">${i}</button>`;
        }
    }

    if (endPage < last_page) {
        if (endPage < last_page - 1) {
            paginationHTML += `<span class="pagination-ellipsis">...</span>`;
        }
        paginationHTML += `<button onclick="loadTransactions(${last_page}, currentFilters)" class="pagination-btn pagination-number">${last_page}</button>`;
    }

    if (current_page < last_page) {
        paginationHTML += `<button onclick="loadTransactions(${
            current_page + 1
        }, currentFilters)" class="pagination-btn pagination-arrow">→</button>`;
    }

    paginationHTML += `</div></div>`;
    container.innerHTML = paginationHTML;
}

function performSearch() {
    const searchTerm = document.getElementById("searchInput").value.trim();
    const filters = searchTerm ? { search: searchTerm } : {};
    loadTransactions(1, filters);
}

function openTransactionModal(transaction = null) {
    const modal = document.getElementById("transactionModal");
    const title = document.getElementById("modalTitle");
    const form = document.getElementById("transactionForm");

    if (!modal || !title || !form) {
        console.error("❌ Elementos do modal não encontrados!");
        return;
    }

    title.textContent = transaction ? "Editar Transação" : "Nova Transação";

    if (transaction) {
        document.getElementById("amount").value = transaction.amount;
        document.getElementById("cpf").value = transaction.cpf;
        document.getElementById("notes").value = transaction.notes || "";
        form.dataset.transactionId = transaction.id;
    } else {
        form.reset();
        delete form.dataset.transactionId;
    }

    modal.style.display = "flex";
}

async function saveTransaction() {
    try {
        const amount = document.getElementById("amount").value;
        const cpf = document.getElementById("cpf").value;
        const notes = document.getElementById("notes").value;
        const documentFile = document.getElementById("document").files[0];

        const transactionId =
            document.getElementById("transactionForm").dataset.transactionId;

        const url = transactionId
            ? `${API_BASE_URL}/transactions/${transactionId}`
            : `${API_BASE_URL}/transactions`;

        const method = transactionId ? "PUT" : "POST";

        let requestBody;
        let headers = {
            Authorization: `Bearer ${localStorage.getItem("authToken")}`,
        };

        if (transactionId) {
            requestBody = JSON.stringify({ amount, cpf, notes });
            headers["Content-Type"] = "application/json";
        } else {
            const formData = new FormData();
            formData.append("amount", amount);
            formData.append("cpf", cpf);
            formData.append("notes", notes);
            if (documentFile) {
                formData.append("document", documentFile);
            }
            requestBody = formData;
        }

        const response = await fetch(url, {
            method: method,
            headers: headers,
            body: requestBody,
        });

        if (!response.ok) {
            const errorText = await response.text();
            console.error("Erro na resposta:", errorText);
            throw new Error(
                `HTTP ${response.status}: ${response.statusText} - ${errorText}`
            );
        }

        const data = await response.json();

        if (data.success) {
            closeModal();
            loadTransactions(currentPage, currentFilters);
            showSuccess(
                transactionId
                    ? "Transação atualizada com sucesso!"
                    : "Transação criada com sucesso!"
            );
        } else {
            console.error("❌ Erro na resposta da API:", data);
            showError(data.message || "Erro ao salvar transação");
        }
    } catch (error) {
        console.error("❌ Erro completo:", error);
        showError("Erro de conexão: " + error.message);
    }
}

async function viewTransaction(id) {
    try {
        const token = localStorage.getItem("authToken");
        const response = await fetch(`${API_BASE_URL}/transactions/${id}`, {
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: "application/json",
            },
        });

        const data = await response.json();

        if (data.success) {
            const transaction = data.data;
            displayTransactionDetails(transaction);
        } else {
            showError("Erro ao carregar transação");
        }
    } catch (error) {
        showError("Erro de conexão");
    }
}

function displayTransactionDetails(transaction) {
    const modal = document.getElementById("viewModal");
    const content = modal.querySelector(".modal-content");

    let documentHtml = "";
    if (transaction.document_path) {
        const filename = transaction.document_path.split("/").pop();
        documentHtml = `
            <div class="document-info">
                <strong>Documento:</strong>
                <a href="/api/v1/documents/${transaction.id}/${filename}" target="_blank" class="document-link">
                     ${filename}
                </a>
            </div>
        `;
    }

    content.innerHTML = `
        <div class="modal-header">
            <h2>Detalhes da Transação</h2>
            <span class="close" onclick="closeViewModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div class="transaction-details">
                <p><strong>ID:</strong> ${transaction.id}</p>
                <p><strong>Valor:</strong> ${formatCurrency(
                    transaction.amount
                )}</p>
                <p><strong>CPF:</strong> ${transaction.cpf}</p>
                <p><strong>Status:</strong> <span class="status-badge status-${
                    transaction.status
                }">${getStatusLabel(transaction.status)}</span></p>
                <p><strong>Observações:</strong> ${
                    transaction.notes || "Nenhuma"
                }</p>
                <p><strong>Criado por:</strong> ${
                    transaction.user?.name || "N/A"
                }</p>
                <p><strong>Data de criação:</strong> ${formatDate(
                    transaction.created_at
                )}</p>
                ${documentHtml}
            </div>
        </div>
    `;

    modal.style.display = "block";
}

async function editTransaction(id) {
    try {
        const token = localStorage.getItem("authToken");
        const response = await fetch(`${API_BASE_URL}/transactions/${id}`, {
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: "application/json",
            },
        });

        const data = await response.json();

        if (data.success) {
            const transaction = data.data;
            openTransactionModal(transaction);
        } else {
            showError("Erro ao carregar transação");
        }
    } catch (error) {
        showError("Erro de conexão");
    }
}

async function deleteTransaction(id) {
    if (!confirm("Tem certeza que deseja excluir esta transação?")) {
        return;
    }

    try {
        const token = localStorage.getItem("authToken");
        const response = await fetch(`${API_BASE_URL}/transactions/${id}`, {
            method: "DELETE",
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: "application/json",
            },
        });

        const data = await response.json();

        if (data.success) {
            loadTransactions(currentPage, currentFilters);
            showSuccess("Transação excluída com sucesso!");
        } else {
            showError(data.message || "Erro ao excluir transação");
        }
    } catch (error) {
        showError("Erro de conexão");
    }
}

async function approveTransaction(id) {
    try {
        const token = localStorage.getItem("authToken");
        const response = await fetch(
            `${API_BASE_URL}/transactions/${id}/approve`,
            {
                method: "PATCH",
                headers: {
                    Authorization: `Bearer ${token}`,
                    Accept: "application/json",
                },
            }
        );

        const data = await response.json();

        if (data.success) {
            loadTransactions(currentPage, currentFilters);
            showSuccess("Transação aprovada com sucesso!");
        } else {
            showError(data.message || "Erro ao aprovar transação");
        }
    } catch (error) {
        showError("Erro de conexão");
    }
}

async function denyTransaction(id) {
    try {
        const token = localStorage.getItem("authToken");
        const response = await fetch(
            `${API_BASE_URL}/transactions/${id}/deny`,
            {
                method: "PATCH",
                headers: {
                    Authorization: `Bearer ${token}`,
                    Accept: "application/json",
                },
            }
        );

        const data = await response.json();

        if (data.success) {
            loadTransactions(currentPage, currentFilters);
            showSuccess("Transação negada com sucesso!");
        } else {
            showError(data.message || "Erro ao negar transação");
        }
    } catch (error) {
        showError("Erro de conexão");
    }
}

function toggleDropdown(id) {
    const dropdown = document.getElementById(`dropdown-${id}`);
    const allDropdowns = document.querySelectorAll(".dropdown-menu");

    allDropdowns.forEach((d) => {
        if (d.id !== `dropdown-${id}`) {
            d.classList.remove("show");
        }
    });

    dropdown.classList.toggle("show");
}

function closeModal() {
    document.getElementById("transactionModal").style.display = "none";
    document.getElementById("transactionForm").reset();
}

function closeViewModal() {
    document.getElementById("viewModal").style.display = "none";
}

function logout() {
    localStorage.removeItem("authToken");
    localStorage.removeItem("userData");
    window.location.href = "/index.html";
}

function getStatusLabel(status) {
    const labels = {
        processing: "Em processamento",
        approved: "Aprovada",
        denied: "Negada",
    };
    return labels[status] || status;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return (
        date.toLocaleDateString("pt-BR") +
        " " +
        date.toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit" })
    );
}

function formatCurrency(amount) {
    return new Intl.NumberFormat("pt-BR", {
        style: "currency",
        currency: "BRL",
    }).format(amount);
}

function showError(message) {
    alert("Erro: " + message);
}

function showSuccess(message) {
    alert("Sucesso: " + message);
}

document.addEventListener("click", (e) => {
    if (!e.target.closest(".transaction-actions")) {
        document
            .querySelectorAll(".dropdown-menu")
            .forEach((d) => d.classList.remove("show"));
    }
});
