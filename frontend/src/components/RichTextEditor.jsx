import { useEffect, useRef } from 'react'
import Quill from 'quill'
import 'quill/dist/quill.snow.css'

function RichTextEditor({ initialValue = '', onChange, placeholder = '' }) {
  const wrapperRef = useRef(null)
  const onChangeRef = useRef(onChange)
  const initialValueRef = useRef(initialValue)

  useEffect(() => {
    onChangeRef.current = onChange
  }, [onChange])

  useEffect(() => {
    const wrapper = wrapperRef.current

    if (!wrapper) {
      return undefined
    }

    const holder = document.createElement('div')
    wrapper.appendChild(holder)

    const quill = new Quill(holder, {
      theme: 'snow',
      placeholder,
      modules: {
        toolbar: [
          [{ header: [2, 3, 4, false] }],
          ['bold', 'italic', 'underline'],
          [{ list: 'ordered' }, { list: 'bullet' }],
          ['blockquote', 'link'],
          [{ align: [] }],
          ['clean'],
        ],
      },
    })

    if (initialValueRef.current) {
      quill.clipboard.dangerouslyPasteHTML(initialValueRef.current)
    }

    const handleChange = () => {
      const html = quill.root.innerHTML
      onChangeRef.current?.(html === '<p><br></p>' ? '' : html)
    }

    quill.on('text-change', handleChange)

    return () => {
      quill.off('text-change', handleChange)
      wrapper.innerHTML = ''
    }
  }, [placeholder])

  return <div className="rich-editor" ref={wrapperRef} />
}

export default RichTextEditor
