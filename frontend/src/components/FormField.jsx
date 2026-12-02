/**
 * Pembungkus input + label + pesan error validasi.
 *
 * `error` berasal dari ApiError.errors milik Laravel, bentuknya ARRAY:
 *   { name: ['Nama wajib diisi.', 'Nama maksimal 100 karakter.'] }
 * Kita tampilkan pesan pertama saja: error[0].
 *
 * Contoh:
 *   <FormField label="Nama" error={form.errors.name}>
 *     <input name="name" value={form.values.name} onChange={form.handleChange} />
 *   </FormField>
 */
export function FormField({ label, error, hint, children }) {
  return (
    <label className={`field ${error ? 'field-invalid' : ''}`}>
      <span className="field-label">{label}</span>
      {children}
      {hint && !error && <span className="field-hint">{hint}</span>}
      {error && <span className="field-error">{error[0]}</span>}
    </label>
  )
}
