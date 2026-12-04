<script setup>
import { computed, ref, watch } from 'vue'
import * as XLSX from 'xlsx'
import { jsPDF } from 'jspdf'
import { autoTable } from 'jspdf-autotable'

const props = defineProps({
  rows: { type: Array, default: () => [] },
  columns: { type: Array, required: true },
  title: { type: String, default: 'Datos' },
  fileName: { type: String, default: 'datos' }
})

const search = ref('')
const pageSize = ref(10)
const currentPage = ref(1)

function displayValue(row, column) {
  const value = row[column.key]
  return column.formatter ? column.formatter(value, row) : value
}

const searchableColumns = computed(() => props.columns.filter(c => c.searchable !== false && c.key !== 'actions'))
const filteredRows = computed(() => {
  const text = search.value.trim().toLowerCase()
  if (!text) return props.rows

  return props.rows.filter(row => {
    return searchableColumns.value.some(col => {
      const val = displayValue(row, col)
      return String(val ?? '').toLowerCase().includes(text)
    })
  })
})

const totalPages = computed(() => Math.ceil(filteredRows.value.length / pageSize.value) || 1)
const paginatedRows = computed(() => {
  const start = (currentPage.value - 1) * pageSize.value
  return filteredRows.value.slice(start, start + pageSize.value)
})

watch([search, pageSize], () => {
  currentPage.value = 1
})

function exportExcel() {
  const dataToExport = filteredRows.value.map(row => {
    const obj = {}
    props.columns.forEach(col => {
      if (col.key !== 'actions') {
        obj[col.label] = displayValue(row, col)
      }
    })
    return obj
  })

  const ws = XLSX.utils.json_to_sheet(dataToExport)
  const wb = XLSX.utils.book_new()
  XLSX.utils.book_append_sheet(wb, ws, 'Datos')
  XLSX.writeFile(wb, `${props.fileName}.xlsx`)
}

function exportPDF() {
  const doc = new jsPDF()
  const tableColumn = props.columns.filter(c => c.key !== 'actions').map(c => c.label)
  const tableRows = filteredRows.value.map(row =>
    props.columns.filter(c => c.key !== 'actions').map(c => displayValue(row, c))
  )

  doc.text(props.title, 14, 15)
  autoTable(doc, {
    head: [tableColumn],
    body: tableRows,
    startY: 20,
    theme: 'grid',
    styles: { fontSize: 8 },
    headStyles: { fillColor: [41, 128, 185] }
  })
  doc.save(`${props.fileName}.pdf`)
}
</script>

<template>
  <div class="data-grid">
    <div class="toolbar">
      <div class="search-box">
        <input v-model="search" type="text" placeholder="Buscar..." />
      </div>
      <div class="actions">
        <label>Mostrar
          <select v-model="pageSize">
            <option :value="5">5</option>
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
          </select>
          registros
        </label>
        <button class="btn-excel" @click="exportExcel">Excel</button>
        <button class="btn-pdf" @click="exportPDF">PDF</button>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th v-for="col in columns" :key="col.key">{{ col.label }}</th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="paginatedRows.length === 0">
          <td :colspan="columns.length" class="empty">No hay registros para mostrar</td>
        </tr>
        <tr v-for="(row, index) in paginatedRows" :key="row.id || index">
          <td v-for="col in columns" :key="col.key">
            <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
              {{ displayValue(row, col) }}
            </slot>
          </td>
        </tr>
      </tbody>
    </table>

    <div class="pagination">
      <button :disabled="currentPage === 1" @click="currentPage--">Anterior</button>
      <span>Página {{ currentPage }} de {{ totalPages }}</span>
      <button :disabled="currentPage === totalPages" @click="currentPage++">Siguiente</button>
    </div>
  </div>
</template>

<style scoped>
.data-grid { width: 100%; background: white; padding: 1rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.toolbar { display: flex; justify-content: space-between; margin-bottom: 1rem; flex-wrap: wrap; gap: 1rem; }
.search-box input { padding: 0.5rem; border: 1px solid #ccc; border-radius: 4px; width: 250px; }
.actions { display: flex; gap: 0.5rem; align-items: center; }
button { padding: 0.5rem 1rem; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
button:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-excel { background: #1d6f42; color: white; }
.btn-pdf { background: #b30b00; color: white; }
table { width: 100%; border-collapse: collapse; margin-bottom: 1rem; }
th, td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #eee; }
th { background: #f8f9fa; font-weight: bold; }
.empty { text-align: center; color: #888; }
.pagination { display: flex; justify-content: center; align-items: center; gap: 1rem; margin-top: 1rem; }
.pagination button { background: #eee; }
</style>