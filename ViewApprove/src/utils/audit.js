export const AUDIT_ACTIONS = {
  'auth.login': { label: 'Login', cls: 'bg-sky-50 text-sky-800 ring-sky-200' },
  'auth.logout': { label: 'Logout', cls: 'bg-slate-100 text-slate-700 ring-slate-200' },
  'user.registered': { label: 'Registrasi', cls: 'bg-sky-50 text-sky-800 ring-sky-200' },
  'pengajuan.created': { label: 'Buat Pengajuan', cls: 'bg-indigo-50 text-indigo-800 ring-indigo-200' },
  'pengajuan.approved_atasan': { label: 'Setujui (Atasan)', cls: 'bg-emerald-50 text-emerald-800 ring-emerald-200' },
  'pengajuan.rejected_atasan': { label: 'Tolak (Atasan)', cls: 'bg-rose-50 text-rose-800 ring-rose-200' },
  'pengajuan.approved_direktur': { label: 'Setujui (Direktur)', cls: 'bg-emerald-50 text-emerald-800 ring-emerald-200' },
  'pengajuan.rejected_direktur': { label: 'Tolak (Direktur)', cls: 'bg-rose-50 text-rose-800 ring-rose-200' },
  'profile.updated': { label: 'Perbarui Profil', cls: 'bg-teal-50 text-teal-800 ring-teal-200' },
  'user.created': { label: 'Tambah Akun', cls: 'bg-fuchsia-50 text-fuchsia-800 ring-fuchsia-200' },
  'user.updated': { label: 'Ubah Akun', cls: 'bg-amber-50 text-amber-800 ring-amber-200' },
  'user.deleted': { label: 'Hapus Akun', cls: 'bg-rose-50 text-rose-800 ring-rose-200' },
  'category.created': { label: 'Tambah Kategori', cls: 'bg-cyan-50 text-cyan-800 ring-cyan-200' },
  'category.updated': { label: 'Ubah Kategori', cls: 'bg-amber-50 text-amber-800 ring-amber-200' },
  'category.deleted': { label: 'Hapus Kategori', cls: 'bg-rose-50 text-rose-800 ring-rose-200' },
  'app.created': { label: 'Tambah Aplikasi', cls: 'bg-lime-50 text-lime-800 ring-lime-200' },
  'app.updated': { label: 'Ubah Aplikasi', cls: 'bg-amber-50 text-amber-800 ring-amber-200' },
  'app.deleted': { label: 'Hapus Aplikasi', cls: 'bg-rose-50 text-rose-800 ring-rose-200' },
  'subapp.created': { label: 'Tambah Sub-Aplikasi', cls: 'bg-lime-50 text-lime-800 ring-lime-200' },
  'subapp.deleted': { label: 'Hapus Sub-Aplikasi', cls: 'bg-rose-50 text-rose-800 ring-rose-200' },
  'kopsurat.updated': { label: 'Perbarui Kop Surat', cls: 'bg-violet-50 text-violet-800 ring-violet-200' },
}

export function auditAction(action) {
  return AUDIT_ACTIONS[action] || {
    label: action.replaceAll('_', ' '),
    cls: 'bg-slate-100 text-slate-700 ring-slate-200',
  }
}

export function auditSummary(log) {
  const meta = log.meta || {}
  const bits = []
  if (log.subject_type) bits.push(`${log.subject_type.split('\\').pop()} #${log.subject_id}`)
  if (meta.atasan_count != null) bits.push(`${meta.atasan_count} atasan`)
  if (meta.sub_app_count != null) bits.push(`${meta.sub_app_count} aplikasi`)
  if (meta.role) bits.push(`role ${meta.role}`)
  if (meta.instansi) bits.push(meta.instansi)
  if (meta.via) bits.push(`via ${meta.via}`)
  return bits.join(' · ') || '—'
}