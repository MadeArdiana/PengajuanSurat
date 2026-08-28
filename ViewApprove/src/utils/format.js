export function formatDate(iso, withTime = true) {
  if (!iso) return '—'
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return '—'
  const parts = {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  }
  const datePart = date.toLocaleDateString('id-ID', parts)
  if (!withTime) return datePart
  const timePart = date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
  return `${datePart}, ${timePart}`
}

export function initials(name = '') {
  return name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((word) => word[0] || '')
    .join('')
    .toUpperCase() || '?'
}

export function plural(count, singular, pluralWord) {
  return count === 1 ? singular : pluralWord
}