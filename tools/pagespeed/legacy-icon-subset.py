import sys
from fontTools import subset
from fontTools.ttLib import TTFont
from fontTools.pens.recordingPen import RecordingPen

source, target = sys.argv[1:3]
codepoint = 0xF067
font = TTFont(source)
assert codepoint in font.getBestCmap()

def signature(current):
    glyph_name = current.getBestCmap()[codepoint]
    glyph = current.getGlyphSet()[glyph_name]
    pen = RecordingPen()
    glyph.draw(pen)
    return glyph.width, pen.value

original = signature(font)
subset_builder = subset.Subsetter()
subset_builder.populate(unicodes=[codepoint])
subset_builder.subset(font)
font.flavor = 'woff2'
font.save(target)
with TTFont(target) as converted:
    assert set(converted.getBestCmap()) == {codepoint}
    assert signature(converted) == original
