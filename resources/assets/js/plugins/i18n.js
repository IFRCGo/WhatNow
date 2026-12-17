import Vue from 'vue'
import axios from 'axios'
import store from '~/store'

const FORBIDDEN_KEYS = new Set(['__proto__', 'constructor', 'prototype'])

function isSafeKey (key) {
  return typeof key === 'string' && key.length > 0 && !FORBIDDEN_KEYS.has(key)
}

function resolveMessage (messages, path) {
  if (!messages || typeof messages !== 'object' || typeof path !== 'string') {
    return undefined
  }

  if (isSafeKey(path) && Object.prototype.hasOwnProperty.call(messages, path)) {
    return messages[path]
  }

  const segments = path.split('.')
  let current = messages

  for (let i = 0; i < segments.length; i++) {
    const segment = segments[i]
    if (!isSafeKey(segment) || !current || typeof current !== 'object') {
      return undefined
    }
    if (!Object.prototype.hasOwnProperty.call(current, segment)) {
      return undefined
    }
    current = current[segment]
  }

  return current
}

function formatMessage (template, values) {
  if (!values || typeof template !== 'string') {
    return template
  }

  return template.replace(/\{([^}]+)\}/g, (match, token) => {
    const key = token.trim()

    if (Array.isArray(values)) {
      const idx = Number(key)
      return Number.isInteger(idx) && idx >= 0 && idx < values.length && values[idx] !== undefined
        ? String(values[idx])
        : match
    }

    if (
      typeof values === 'object' &&
      isSafeKey(key) &&
      Object.prototype.hasOwnProperty.call(values, key) &&
      values[key] !== undefined
    ) {
      return String(values[key])
    }

    return match
  })
}

function createI18n ({ locale, messages = {} }) {
  const messagesStore = new Map()
  const state = Vue.observable({
    locale: isSafeKey(locale) ? locale : 'en',
    version: 0
  })

  Object.keys(messages).forEach((code) => {
    if (isSafeKey(code) && messages[code] && typeof messages[code] === 'object') {
      messagesStore.set(code, messages[code])
    }
  })

  const instance = {
    get locale () {
      return state.locale
    },
    set locale (value) {
      if (isSafeKey(value) && state.locale !== value) {
        state.locale = value
      }
    },
    getLocaleMessage (code) {
      if (!isSafeKey(code) || !messagesStore.has(code)) {
        return {}
      }
      return messagesStore.get(code)
    },
    setLocaleMessage (code, data) {
      if (!isSafeKey(code) || !data || typeof data !== 'object') {
        return
      }
      messagesStore.set(code, data)
      state.version += 1
    },
    t (key, values) {
      // Touch reactive properties so Vue templates re-render on locale/message updates
      const activeLocale = state.locale
      void state.version

      const resolved = resolveMessage(messagesStore.get(activeLocale), key)
      if (typeof resolved !== 'string') {
        return key
      }

      return formatMessage(resolved, values)
    }
  }

  return instance
}

const { locale, translations } = window.config

export const i18n = createI18n({
  locale,
  messages: {
    [locale]: translations
  }
})

Vue.prototype.$t = function (key, values) {
  return i18n.t(key, values)
}

Vue.prototype.$i18n = i18n

Vue.component('i18n', {
  name: 'i18n',
  functional: true,
  props: {
    path: {
      type: String,
      required: true
    },
    tag: {
      type: String,
      default: 'span'
    }
  },
  render (h, { props, data, children }) {
    const template = i18n.t(props.path)
    const slotNodes = (children || []).filter(
      (vnode) => vnode && (vnode.tag || (typeof vnode.text === 'string' && vnode.text.trim() !== ''))
    )

    const parts = []
    const regex = /\{(\d+)\}/g
    let lastIndex = 0
    let match

    while ((match = regex.exec(template)) !== null) {
      if (match.index > lastIndex) {
        parts.push(template.slice(lastIndex, match.index))
      }
      const slotIndex = Number(match[1])
      if (slotIndex >= 0 && slotIndex < slotNodes.length) {
        parts.push(slotNodes[slotIndex])
      } else {
        parts.push(match[0])
      }
      lastIndex = regex.lastIndex
    }

    if (lastIndex < template.length) {
      parts.push(template.slice(lastIndex))
    }

    return h(props.tag || 'span', data, parts)
  }
})

/**
 * @param {String} locale
 */
export async function setLocale (locale) {
  await loadTranslations(locale)

  if (i18n.locale !== locale) {
    i18n.locale = locale
    store.dispatch('lang/setLocale', { locale })
    document.querySelector('html').setAttribute('lang', locale)
  }
}

/**
 * @param {String} locale
 */
async function loadTranslations (locale) {
  if (Object.keys(i18n.getLocaleMessage(locale)).length === 0) {
    const { data } = await axios.get(`/api/translations/${locale}`)

    i18n.setLocaleMessage(locale, data)
  }
}
