RM = rm -rf
VERSION = $(shell  git describe --tags --abbrev=0)

all: doc

doc:
	cd Docs ; git clone https://github.com/depage/depage-docu.git depage-docu || true
	( cat Docs/Doxyfile ; echo "PROJECT_NUMBER=$(VERSION)" ) | doxygen -

clean:
	$(RM) Docs/depage-docu/ Docs/html/ Tests/.phpunit.cache/

.PHONY: all
.PHONY: clean
.PHONY: test
.PHONY: doc

test:
	cd Tests ; $(MAKE) test


