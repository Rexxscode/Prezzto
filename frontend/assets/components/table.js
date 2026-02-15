class DataTable {
    constructor(elementId, options = {}) {
        this.element = document.getElementById(elementId);
        this.options = {
            data: [],
            columns: [],
            searchable: true,
            sortable: true,
            pagination: true,
            pageSize: 10,
            ...options
        };
        
        this.currentPage = 1;
        this.filteredData = [];
        this.sortColumn = null;
        this.sortDirection = 'asc';
        
        this.init();
    }
    
    init() {
        if (!this.element) return;
        
        // Create table container
        this.container = document.createElement('div');
        this.container.className = 'data-table-container';
        
        // Create search box if enabled
        if (this.options.searchable) {
            this.createSearchBox();
        }
        
        // Create table
        this.createTable();
        
        // Create pagination if enabled
        if (this.options.pagination) {
            this.createPagination();
        }
        
        // Replace element with container
        this.element.parentNode.replaceChild(this.container, this.element);
        
        // Load data
        this.loadData(this.options.data);
    }
    
    createSearchBox() {
        const searchContainer = document.createElement('div');
        searchContainer.className = 'table-search-container';
        
        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.className = 'table-search-input';
        searchInput.placeholder = 'Search...';
        searchInput.addEventListener('input', (e) => {
            this.search(e.target.value);
        });
        
        searchContainer.appendChild(searchInput);
        this.container.appendChild(searchContainer);
    }
    
    createTable() {
        this.table = document.createElement('table');
        this.table.className = 'data-table';
        
        // Create header
        const thead = document.createElement('thead');
        const headerRow = document.createElement('tr');
        
        this.options.columns.forEach(column => {
            const th = document.createElement('th');
            th.textContent = column.title || column.data;
            
            // Add sort functionality if enabled
            if (this.options.sortable && column.sortable !== false) {
                th.className = 'sortable';
                th.addEventListener('click', () => this.sort(column.data));
            }
            
            headerRow.appendChild(th);
        });
        
        thead.appendChild(headerRow);
        this.table.appendChild(thead);
        
        // Create body
        this.tbody = document.createElement('tbody');
        this.table.appendChild(this.tbody);
        
        this.container.appendChild(this.table);
    }
    
    createPagination() {
        this.paginationContainer = document.createElement('div');
        this.paginationContainer.className = 'table-pagination-container';
        this.container.appendChild(this.paginationContainer);
    }
    
    loadData(data) {
        this.options.data = data;
        this.filteredData = [...data];
        this.currentPage = 1;
        this.render();
    }
    
    search(query) {
        if (!query) {
            this.filteredData = [...this.options.data];
        } else {
            const searchTerm = query.toLowerCase();
            this.filteredData = this.options.data.filter(row => {
                return this.options.columns.some(column => {
                    const value = row[column.data];
                    return value && String(value).toLowerCase().includes(searchTerm);
                });
            });
        }
        
        this.currentPage = 1;
        this.render();
    }
    
    sort(column) {
        if (this.sortColumn === column) {
            this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            this.sortColumn = column;
            this.sortDirection = 'asc';
        }
        
        this.filteredData.sort((a, b) => {
            const valA = a[column];
            const valB = b[column];
            
            if (valA < valB) return this.sortDirection === 'asc' ? -1 : 1;
            if (valA > valB) return this.sortDirection === 'asc' ? 1 : -1;
            return 0;
        });
        
        this.render();
    }
    
    render() {
        // Clear table body
        this.tbody.innerHTML = '';
        
        // Paginate if needed
        let pageData = this.filteredData;
        if (this.options.pagination) {
            const start = (this.currentPage - 1) * this.options.pageSize;
            const end = start + this.options.pageSize;
            pageData = this.filteredData.slice(start, end);
        }
        
        // Render rows
        pageData.forEach(row => {
            const tr = document.createElement('tr');
            
            this.options.columns.forEach(column => {
                const td = document.createElement('td');
                
                if (column.render) {
                    td.innerHTML = column.render(row[column.data], row);
                } else {
                    td.textContent = row[column.data] || '';
                }
                
                if (column.className) {
                    td.className = column.className;
                }
                
                tr.appendChild(td);
            });
            
            this.tbody.appendChild(tr);
        });
        
        // Show empty state if no data
        if (pageData.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = this.options.columns.length;
            td.textContent = 'No data available';
            td.className = 'text-center py-4 text-gray-500';
            tr.appendChild(td);
            this.tbody.appendChild(tr);
        }
        
        // Update pagination
        if (this.options.pagination) {
            this.renderPagination();
        }
    }
    
    renderPagination() {
        if (!this.paginationContainer) return;
        
        const totalPages = Math.ceil(this.filteredData.length / this.options.pageSize);
        
        if (totalPages <= 1) {
            this.paginationContainer.style.display = 'none';
            return;
        }
        
        this.paginationContainer.style.display = 'flex';
        this.paginationContainer.innerHTML = '';
        
        // Previous button
        const prevBtn = document.createElement('button');
        prevBtn.className = 'btn btn-sm ' + (this.currentPage === 1 ? 'disabled' : '');
        prevBtn.innerHTML = '&laquo;';
        prevBtn.disabled = this.currentPage === 1;
        prevBtn.addEventListener('click', () => {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.render();
            }
        });
        this.paginationContainer.appendChild(prevBtn);
        
        // Page numbers
        for (let i = 1; i <= totalPages; i++) {
            // Show all pages if less than 7
            // Otherwise show first, last, and around current
            if (totalPages <= 7 || 
                i === 1 || 
                i === totalPages || 
                (i >= this.currentPage - 1 && i <= this.currentPage + 1)) {
                
                const pageBtn = document.createElement('button');
                pageBtn.className = 'btn btn-sm ' + (i === this.currentPage ? 'active' : '');
                pageBtn.textContent = i;
                pageBtn.addEventListener('click', () => {
                    this.currentPage = i;
                    this.render();
                });
                this.paginationContainer.appendChild(pageBtn);
            } else if (i === this.currentPage - 2 || i === this.currentPage + 2) {
                const ellipsis = document.createElement('span');
                ellipsis.className = 'pagination-ellipsis';
                ellipsis.textContent = '...';
                this.paginationContainer.appendChild(ellipsis);
            }
        }
        
        // Next button
        const nextBtn = document.createElement('button');
        nextBtn.className = 'btn btn-sm ' + (this.currentPage === totalPages ? 'disabled' : '');
        nextBtn.innerHTML = '&raquo;';
        nextBtn.disabled = this.currentPage === totalPages;
        nextBtn.addEventListener('click', () => {
            if (this.currentPage < totalPages) {
                this.currentPage++;
                this.render();
            }
        });
        this.paginationContainer.appendChild(nextBtn);
        
        // Show info
        const info = document.createElement('span');
        info.className = 'pagination-info';
        info.textContent = `Page ${this.currentPage} of ${totalPages} (${this.filteredData.length} items)`;
        this.paginationContainer.appendChild(info);
    }
    
    addRow(rowData) {
        this.options.data.push(rowData);
        this.loadData(this.options.data);
    }
    
    updateRow(index, rowData) {
        this.options.data[index] = rowData;
        this.loadData(this.options.data);
    }
    
    deleteRow(index) {
        this.options.data.splice(index, 1);
        this.loadData(this.options.data);
    }
    
    clear() {
        this.loadData([]);
    }
    
    getSelectedRows() {
        // Implement row selection if needed
        return [];
    }
    
    refresh() {
        this.render();
    }
    
    destroy() {
        if (this.container && this.container.parentNode) {
            this.container.parentNode.removeChild(this.container);
        }
    }
}