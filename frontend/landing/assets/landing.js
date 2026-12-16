// Ariza shakli: tekshiradi, /api/public/leads ga yuboradi, xatoni maydon ostida ko'rsatadi.
(function () {
  var form = document.getElementById('lead-form')
  if (!form) return
  var msg = JSON.parse(document.getElementById('lead-i18n').textContent)
  var button = form.querySelector('.btn-submit')
  var formError = form.querySelector('.form-error')
  var success = document.querySelector('.form-success')
  var label = button.textContent
  var PHONE = /^\+?[0-9\s\-()]{7,25}$/
  var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

  function setError(name, text) {
    var field = form.querySelector('.field-' + name)
    if (!field) return
    field.classList.toggle('has-error', !!text)
    field.querySelector('.field-error').textContent = text || ''
    var input = field.querySelector('input, textarea')
    if (text) input.setAttribute('aria-invalid', 'true')
    else input.removeAttribute('aria-invalid')
  }

  function value(name) {
    return (form.elements[name].value || '').trim()
  }

  function validate() {
    var errors = {}
    if (!value('organization_name')) errors.organization_name = msg.organization_name
    if (!value('contact_name')) errors.contact_name = msg.contact_name
    if (!PHONE.test(value('phone'))) errors.phone = msg.phone
    if (value('email') && !EMAIL.test(value('email'))) errors.email = msg.email
    var count = value('trainees_count')
    if (count && !(/^\d+$/.test(count) && +count >= 1)) errors.trainees_count = msg.trainees_count
    return errors
  }

  function showErrors(errors) {
    ;['organization_name', 'contact_name', 'phone', 'email', 'trainees_count', 'message'].forEach(function (name) {
      setError(name, errors[name])
    })
    var first = Object.keys(errors)[0]
    if (first && form.elements[first]) form.elements[first].focus()
  }

  form.addEventListener('input', function (e) {
    if (e.target.name) setError(e.target.name, '')
  })

  form.addEventListener('submit', function (e) {
    e.preventDefault()
    if (button.disabled) return
    formError.textContent = ''
    var errors = validate()
    if (Object.keys(errors).length) return showErrors(errors)

    var payload = {}
    ;['organization_name', 'contact_name', 'phone', 'email', 'trainees_count', 'message', 'locale', 'website'].forEach(function (name) {
      var v = value(name)
      if (v !== '') payload[name] = name === 'trainees_count' ? Number(v) : v
    })

    button.disabled = true
    button.textContent = button.getAttribute('data-sending')

    fetch(form.getAttribute('data-endpoint'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(payload),
    })
      .then(function (res) {
        if (res.status === 201) {
          form.hidden = true
          success.hidden = false
          success.setAttribute('tabindex', '-1')
          success.focus()
          return
        }
        if (res.status === 422) {
          return res.json().then(function (body) {
            var mapped = {}
            Object.keys(body.errors || {}).forEach(function (name) {
              mapped[name] = msg[name] || msg.required
            })
            showErrors(mapped)
          })
        }
        formError.textContent = res.status === 429 ? msg.tooMany : msg.network
      })
      .catch(function () {
        formError.textContent = msg.network
      })
      .then(function () {
        button.disabled = false
        button.textContent = label
      })
  })
})()
