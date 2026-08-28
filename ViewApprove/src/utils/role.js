export const ROLE_OPTIONS = [
  { value: 'user', label: 'User' },
  { value: 'atasan', label: 'Atasan' },
  { value: 'direktur', label: 'Direktur' },
  { value: 'admin', label: 'Admin' },
]

export const ROLE_LABELS = Object.fromEntries(ROLE_OPTIONS.map((r) => [r.value, r.label]))

export const ROLE_BADGE = {
  user: 'bg-slate-100 text-slate-800 ring-slate-200',
  atasan: 'bg-sky-50 text-sky-800 ring-sky-200',
  direktur: 'bg-violet-50 text-violet-800 ring-violet-200',
  admin: 'bg-rose-50 text-rose-800 ring-rose-200',
}

export function roleLabel(role) {
  return ROLE_LABELS[role] || role
}