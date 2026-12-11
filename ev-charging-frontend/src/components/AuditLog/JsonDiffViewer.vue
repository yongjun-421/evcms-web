<template>
  <div class="json-diff-viewer">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <!-- Old Data Column -->
      <div class="border border-gray-300 rounded-lg overflow-hidden">
        <div class="bg-red-50 border-b border-red-200 px-4 py-2">
          <h3 class="text-sm font-semibold text-red-800">Old Data</h3>
        </div>
        <div class="p-4 bg-white overflow-x-auto">
          <pre class="text-xs font-mono"><code v-html="highlightedOldData"></code></pre>
        </div>
      </div>

      <!-- New Data Column -->
      <div class="border border-gray-300 rounded-lg overflow-hidden">
        <div class="bg-green-50 border-b border-green-200 px-4 py-2">
          <h3 class="text-sm font-semibold text-green-800">New Data</h3>
        </div>
        <div class="p-4 bg-white overflow-x-auto">
          <pre class="text-xs font-mono"><code v-html="highlightedNewData"></code></pre>
        </div>
      </div>
    </div>

    <!-- Changes Summary -->
    <div v-if="changesSummary.length > 0" class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
      <h4 class="text-sm font-semibold text-blue-800 mb-2">Changes Summary:</h4>
      <ul class="text-sm text-blue-700 space-y-1">
        <li v-for="(change, index) in changesSummary" :key="index" class="flex items-start">
          <span class="mr-2">•</span>
          <span>{{ change }}</span>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  oldData: {
    type: [Object, Array, null],
    default: null
  },
  newData: {
    type: [Object, Array, null],
    default: null
  }
});

/**
 * Format JSON with proper indentation
 */
const formatJSON = (data) => {
  if (data === null || data === undefined) {
    return 'null';
  }
  return JSON.stringify(data, null, 2);
};

/**
 * Get all keys from both old and new data
 */
const getAllKeys = () => {
  const keys = new Set();
  
  if (props.oldData && typeof props.oldData === 'object') {
    Object.keys(props.oldData).forEach(key => keys.add(key));
  }
  
  if (props.newData && typeof props.newData === 'object') {
    Object.keys(props.newData).forEach(key => keys.add(key));
  }
  
  return Array.from(keys);
};

/**
 * Compare values and determine change type
 */
const compareValues = (oldVal, newVal) => {
  if (oldVal === undefined && newVal !== undefined) return 'added';
  if (oldVal !== undefined && newVal === undefined) return 'removed';
  if (JSON.stringify(oldVal) !== JSON.stringify(newVal)) return 'changed';
  return 'unchanged';
};

/**
 * Highlight JSON with diff colors
 */
const highlightJSON = (data, isOld = true) => {
  if (!data) return '<span class="text-gray-400">null</span>';
  
  const formatted = formatJSON(data);
  const lines = formatted.split('\n');
  const otherData = isOld ? props.newData : props.oldData;
  
  if (!otherData || typeof data !== 'object' || typeof otherData !== 'object') {
    return escapeHtml(formatted);
  }
  
  // Highlight changed fields
  let result = '';
  const keys = getAllKeys();
  
  lines.forEach((line, index) => {
    let highlightedLine = escapeHtml(line);
    
    // Check if this line contains a key
    keys.forEach(key => {
      const keyPattern = new RegExp(`"${key}":`);
      if (keyPattern.test(line)) {
        const changeType = compareValues(props.oldData?.[key], props.newData?.[key]);
        
        if (changeType === 'added') {
          highlightedLine = `<span class="bg-green-100 text-green-800">${highlightedLine}</span>`;
        } else if (changeType === 'removed') {
          highlightedLine = `<span class="bg-red-100 text-red-800">${highlightedLine}</span>`;
        } else if (changeType === 'changed') {
          highlightedLine = `<span class="bg-yellow-100 text-yellow-800">${highlightedLine}</span>`;
        }
      }
    });
    
    result += highlightedLine + '\n';
  });
  
  return result;
};

/**
 * Escape HTML to prevent XSS
 */
const escapeHtml = (text) => {
  const map = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;'
  };
  return text.replace(/[&<>"']/g, m => map[m]);
};

/**
 * Highlighted old data
 */
const highlightedOldData = computed(() => {
  return highlightJSON(props.oldData, true);
});

/**
 * Highlighted new data
 */
const highlightedNewData = computed(() => {
  return highlightJSON(props.newData, false);
});

/**
 * Generate changes summary
 */
const changesSummary = computed(() => {
  const summary = [];
  
  if (!props.oldData && !props.newData) {
    return summary;
  }
  
  if (!props.oldData) {
    summary.push('All fields were added (new record created)');
    return summary;
  }
  
  if (!props.newData) {
    summary.push('All fields were removed (record deleted)');
    return summary;
  }
  
  if (typeof props.oldData !== 'object' || typeof props.newData !== 'object') {
    return summary;
  }
  
  const keys = getAllKeys();
  
  keys.forEach(key => {
    const changeType = compareValues(props.oldData[key], props.newData[key]);
    
    if (changeType === 'added') {
      summary.push(`Field "${key}" was added`);
    } else if (changeType === 'removed') {
      summary.push(`Field "${key}" was removed`);
    } else if (changeType === 'changed') {
      const oldVal = JSON.stringify(props.oldData[key]);
      const newVal = JSON.stringify(props.newData[key]);
      summary.push(`Field "${key}" changed from ${oldVal} to ${newVal}`);
    }
  });
  
  if (summary.length === 0) {
    summary.push('No changes detected');
  }
  
  return summary;
});
</script>

<style scoped>
.json-diff-viewer pre {
  margin: 0;
  white-space: pre-wrap;
  word-wrap: break-word;
}

.json-diff-viewer code {
  display: block;
  line-height: 1.5;
}
</style>
