// The sizes of the bars, apart so that they can be tested without a browser.

// The longest bar takes the whole width. A value above zero is never invisible.
export function barWidth(value, max, width) {
  return value > 0 ? Math.max(2, Math.round((value / max) * width)) : 0
}
