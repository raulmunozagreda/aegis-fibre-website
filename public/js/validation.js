// Rules of the quote form, the same as app/services/QuoteValidator.php. They only help the
// user: the ones that protect are in PHP. tests/form-cases.json is run against both.

const MAX_LENGTH = { name: 100, phone: 20, email: 255, location: 100, message: 1000 }
const REQUIRED = ['name', 'phone', 'service', 'location', 'privacy']
const SERVICES = ['home', 'business', 'street']

// Errors that typing more cannot fix, so they are shown at once. The rest wait until the
// user leaves the field: "phone too short" on the first digit would only get in the way.
export function isShownWhileTyping(error) {
  return error === 'phone_chars' || error.endsWith('_long')
}

// Error code, or null if the value is fine.
export function errorFor(field, rawValue) {
  const value = rawValue.replaceAll('\r\n', '\n').trim()

  if (value === '') return REQUIRED.includes(field) ? `${field}_required` : null

  // [...value] counts characters as PHP does. "😀".length would be 2.
  if ([...value].length > MAX_LENGTH[field]) return `${field}_long`

  switch (field) {
    case 'phone':
      if (!/^\+?[0-9 ().-]*$/.test(value)) return 'phone_chars'
      return value.replace(/[^0-9]/g, '').length < 9 ? 'phone_short' : null
    case 'email':
      return /^[^\s@]+@([^\s@.]+\.)+[^\s@.]{2,}$/u.test(value) ? null : 'email_invalid'
    case 'service':
      return SERVICES.includes(value) ? null : 'service_required'
    case 'privacy':
      return value === '1' ? null : 'privacy_required'
    default:
      return null
  }
}
