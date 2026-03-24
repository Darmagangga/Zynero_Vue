const disableAutocomplete = (root: ParentNode) => {
  const elements = root.querySelectorAll('form, input, textarea, select')

  elements.forEach((element) => {
    if (element instanceof HTMLFormElement) {
      element.setAttribute('autocomplete', 'off')
      return
    }

    if (
      element instanceof HTMLInputElement ||
      element instanceof HTMLTextAreaElement ||
      element instanceof HTMLSelectElement
    ) {
      element.setAttribute('autocomplete', 'off')
      element.setAttribute('autocorrect', 'off')
      element.setAttribute('autocapitalize', 'off')
      element.setAttribute('spellcheck', 'false')
    }
  })
}

export default defineNuxtPlugin(() => {
  if (typeof document === 'undefined') return

  const run = () => disableAutocomplete(document)

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', run, { once: true })
  } else {
    run()
  }

  const observer = new MutationObserver((mutations) => {
    mutations.forEach((mutation) => {
      mutation.addedNodes.forEach((node) => {
        if (!(node instanceof HTMLElement)) return

        if (node.matches('form, input, textarea, select')) {
          disableAutocomplete(node.parentNode || document)
          return
        }

        disableAutocomplete(node)
      })
    })
  })

  observer.observe(document.body, {
    childList: true,
    subtree: true
  })
})
