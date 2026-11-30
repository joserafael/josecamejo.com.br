<template>
  <div class="md-editor">
    <div class="md-toolbar">
      <div class="md-toolbar-actions">
        <button type="button" title="Título H2" @click="insertLinePrefix('## ')">H2</button>
        <button type="button" title="Título H3" @click="insertLinePrefix('### ')">H3</button>
        <span class="md-sep"></span>
        <button type="button" title="Negrito" @click="wrapSelection('**', '**', 'texto')">
          <i class="fas fa-bold"></i>
        </button>
        <button type="button" title="Itálico" @click="wrapSelection('*', '*', 'texto')">
          <i class="fas fa-italic"></i>
        </button>
        <button type="button" title="Código inline" @click="wrapSelection('`', '`', 'codigo')">
          <i class="fas fa-code"></i>
        </button>
        <button type="button" title="Bloco de código" @click="wrapSelection('\n```\n', '\n```\n', 'code')">
          <i class="fas fa-file-code"></i>
        </button>
        <span class="md-sep"></span>
        <button type="button" title="Lista" @click="insertLinePrefix('- ')">
          <i class="fas fa-list-ul"></i>
        </button>
        <button type="button" title="Lista numerada" @click="insertLinePrefix('1. ')">
          <i class="fas fa-list-ol"></i>
        </button>
        <button type="button" title="Citação" @click="insertLinePrefix('> ')">
          <i class="fas fa-quote-right"></i>
        </button>
        <span class="md-sep"></span>
        <button type="button" title="Link" @click="wrapSelection('[', '](https://)', 'texto do link')">
          <i class="fas fa-link"></i>
        </button>
        <button type="button" title="Imagem" @click="wrapSelection('![', '](/uploads/images/imagem.png)', 'alt')">
          <i class="fas fa-image"></i>
        </button>
      </div>

      <div class="md-mode-tabs">
        <button type="button" :class="{ active: mode === 'write' }" @click="mode = 'write'">
          Escrever
        </button>
        <button type="button" :class="{ active: mode === 'split' }" @click="mode = 'split'">
          Dividido
        </button>
        <button type="button" :class="{ active: mode === 'preview' }" @click="mode = 'preview'">
          Prévia
        </button>
      </div>
    </div>

    <div class="md-body" :class="`md-mode-${mode}`">
      <textarea
        v-if="mode !== 'preview'"
        ref="textareaRef"
        class="md-textarea"
        :value="modelValue"
        :required="required"
        :rows="rows"
        placeholder="Escreva o conteúdo em Markdown... (ex: ## Subtítulo, **negrito**, ```php ... ```)"
        @input="$emit('update:modelValue', $event.target.value)"
      ></textarea>

      <div
        v-if="mode !== 'write'"
        class="md-preview post-body"
        v-html="renderedPreview"
      ></div>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, ref } from 'vue';
import { renderMarkdown } from '../utils/markdown';

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  },
  required: {
    type: Boolean,
    default: false,
  },
  rows: {
    type: Number,
    default: 12,
  },
});

const emit = defineEmits(['update:modelValue']);

const textareaRef = ref(null);
const mode = ref('write');

const renderedPreview = computed(() => {
  if (!props.modelValue?.trim()) {
    return '<p style="color: var(--text-faint); font-style: italic;">Prévia do Markdown aparecerá aqui...</p>';
  }
  return renderMarkdown(props.modelValue);
});

function wrapSelection(before, after, placeholder) {
  if (mode.value === 'preview') mode.value = 'write';
  nextTick(() => {
    const el = textareaRef.value;
    if (!el) return;
    const start = el.selectionStart ?? props.modelValue.length;
    const end = el.selectionEnd ?? props.modelValue.length;
    const selected = props.modelValue.slice(start, end) || placeholder;
    const updated =
      props.modelValue.slice(0, start) + before + selected + after + props.modelValue.slice(end);
    emit('update:modelValue', updated);
    nextTick(() => {
      el.focus();
      el.setSelectionRange(start + before.length, start + before.length + selected.length);
    });
  });
}

function insertLinePrefix(prefix) {
  if (mode.value === 'preview') mode.value = 'write';
  nextTick(() => {
    const el = textareaRef.value;
    if (!el) return;
    const start = el.selectionStart ?? props.modelValue.length;
    const lineStart = props.modelValue.lastIndexOf('\n', start - 1) + 1;
    const updated =
      props.modelValue.slice(0, lineStart) + prefix + props.modelValue.slice(lineStart);
    emit('update:modelValue', updated);
    nextTick(() => {
      el.focus();
      const pos = start + prefix.length;
      el.setSelectionRange(pos, pos);
    });
  });
}
</script>
