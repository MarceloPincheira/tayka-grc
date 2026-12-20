<script lang="ts">
import { defineComponent } from 'vue'
import { markdownPreview } from './markdownPreview'

export default defineComponent({
    props: { source: { type: String, required: true } },
    setup(props) {
        return () => markdownPreview(props.source)
    },
})
</script>
