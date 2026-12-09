/** Money is integer paisa everywhere; taka appears only on screen. No floating point. */
export function formatTaka(paisa: unknown): string {
  if (typeof paisa !== 'number') return ''

  return `${Math.trunc(paisa / 100)}.${String(paisa % 100).padStart(2, '0')}`
}

/** Typed taka -> paisa; blank is null; anything else is `'invalid'`, which the API refuses with a field error. */
export function parseTaka(text: string): number | null | 'invalid' {
  const trimmed = text.trim()
  if (trimmed === '') return null

  const match = /^(\d{1,9})(?:\.(\d{0,2}))?$/.exec(trimmed)

  return match ? Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0')) : 'invalid'
}
