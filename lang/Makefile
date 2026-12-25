# Translatable strings are extracted, and MO files compiled, by Galette console commands
CONSOLE = ../../../../bin/console
PLUGIN = $(notdir $(abspath $(CURDIR)/..))

all : extract mo

extract :
	$(CONSOLE) dev:extract $(PLUGIN)

mo :
	$(CONSOLE) dev:compile-locales $(PLUGIN)

.PHONY : all extract mo
