import { defineStore } from 'pinia'

let nextId = 0

export const useToastStore = defineStore('toast', {
  state: () => ({
    items: [],
  }),

  actions: {
    push(kind, text) {
      const item = { id: ++nextId, kind, text }
      this.items.push(item)
      setTimeout(() => this.remove(item.id), 4200)
    },
    success(text) {
      this.push('success', text)
    },
    error(text) {
      this.push('error', text)
    },
    warning(text) {
      this.push('warning', text)
    },
    remove(id) {
      this.items = this.items.filter((item) => item.id !== id)
    },
    dismiss(id) {
      this.remove(id)
    },
  },
})