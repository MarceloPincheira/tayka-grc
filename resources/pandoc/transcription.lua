-- Only retain the visible label. Do not introduce active links, images or HTML.
function Link(element) return element.content end
function Image(element) return element.caption end
function RawInline() return {} end
function RawBlock() return {} end

-- Pandoc moves the Word Title and Subtitle paragraphs out of the document body.
function Pandoc(document)
  local meta = document.meta
  if meta.subtitle then document.blocks:insert(1, pandoc.Para(meta.subtitle)) end
  if meta.title then document.blocks:insert(1, pandoc.Header(1, meta.title)) end
  return document
end
