import { afterEach, describe, expect, it, vi } from 'vitest'
import { staffHeaders, useStaff } from './staff'

afterEach(() => {
  useStaff.getState().clear()
  vi.useRealTimers()
})

describe('staff token', () => {
  it('sends nothing until someone is identified', () => {
    expect(staffHeaders()).toEqual({})
  })

  it('sends the token while valid and drops it once expired', () => {
    vi.useFakeTimers()
    useStaff.getState().set('abc', 'Rina', 600)
    expect(staffHeaders()).toEqual({ 'X-Staff-Token': 'abc' })
    vi.advanceTimersByTime(601_000)
    expect(staffHeaders()).toEqual({})
    expect(useStaff.getState().name).toBeNull()
  })
})
