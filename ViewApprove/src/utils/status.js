export const STATUS = {
  pending: {
    label: 'Menunggu Atasan',
    badge: 'bg-amber-50 text-amber-800 ring-amber-200',
    dot: 'bg-amber-500',
  },
  awaiting_direksi: {
    label: 'Menunggu Direktur',
    badge: 'bg-sky-50 text-sky-800 ring-sky-200',
    dot: 'bg-sky-500',
  },
  approved: {
    label: 'Disetujui',
    badge: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    dot: 'bg-emerald-500',
  },
  rejected: {
    label: 'Ditolak',
    badge: 'bg-rose-50 text-rose-800 ring-rose-200',
    dot: 'bg-rose-500',
  },
}

export const ATASAN_STATE = {
  approved: { label: 'Setuju', cls: 'bg-emerald-100 text-emerald-800' },
  rejected: { label: 'Ditolak', cls: 'bg-rose-100 text-rose-800' },
  waiting: { label: 'Menunggu', cls: 'bg-slate-100 text-slate-600' },
}

export function atasanState(pivot) {
  if (pivot?.rejected_at) return 'rejected'
  if (pivot?.approved_at) return 'approved'
  return 'waiting'
}

export function statusOf(pengajuan) {
  return STATUS[pengajuan.status] || {
    label: pengajuan.status,
    badge: 'bg-slate-100 text-slate-700 ring-slate-200',
    dot: 'bg-slate-400',
  }
}