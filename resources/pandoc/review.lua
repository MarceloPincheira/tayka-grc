-- Los marcadores solo identifican posiciones. PHP vuelve a comprobar los bytes y el formato.
function Link(element) return element.content end
function Image(element)
  local name = element.src:match("^media/([%w_.-]+)$")
  return pandoc.Str("TAYKAIMAGEBEGIN" .. (name or "pendiente") .. "TAYKAIMAGEEND")
end
function RawInline() return {} end
function RawBlock() return {} end
function Pandoc(document)
  local meta = document.meta
  if meta.subtitle then document.blocks:insert(1, pandoc.Para(meta.subtitle)) end
  if meta.title then document.blocks:insert(1, pandoc.Header(1, meta.title)) end
  return document
end
